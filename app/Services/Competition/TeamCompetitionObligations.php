<?php

namespace App\Services\Competition;

use App\Enums\CompetitionStatus;
use App\Models\Competition\Competition;
use App\Models\Game;
use App\Models\Participant;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamRosterLocks;
use App\Services\Team\TeamSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Official commitments start at successful roster registration, not at kickoff.
 * Every immutable revision has its own reference; removed players are released
 * only when a permitted roster amendment commits.
 */
final class TeamCompetitionObligations
{
    public function __construct(private TeamRosterLocks $locks, private TeamSettings $settings)
    {
    }

    public static function reference(string $participantId, int $revision): string
    {
        return 'competition-roster:'.$participantId.':'.$revision;
    }

    public function lockGame(Game $game): Game
    {
        return $this->settings->lockGameAndSettings($game)['game'];
    }

    /** Caller holds game/settings, users, team, competition and participant locks. */
    public function replace(Participant $participant, Team $team, int $revision, array $players, ?object $previous): void
    {
        $this->requireTransaction();
        if (!$participant->isTeam() || (int) $participant->participant_id !== (int) $team->id) {
            $this->fail('شناسه ترکیب رسمی معتبر نیست.');
        }

        $reference = self::reference($participant->id, $revision);
        foreach (array_unique($players) as $id) {
            $this->locks->acquire(User::query()->findOrFail($id), $team, $reference);
        }

        if ($previous) {
            $oldReference = self::reference($participant->id, (int) $previous->revision);
            $rows = DB::table('team_roster_locks')->where('roster_reference', $oldReference)
                ->where('team_id', $team->id)->whereNull('released_at')->orderBy('user_id')->lockForUpdate()->get();
            foreach ($rows as $row) {
                $this->locks->release(User::withTrashed()->findOrFail($row->user_id), $team, $oldReference);
            }
        }
    }

    /** Verify official commitment coverage without consulting current membership. */
    public function assertOfficial(Participant $participant, object $roster): void
    {
        $this->requireTransaction();
        $expected = array_merge(json_decode($roster->starters, true, 512, JSON_THROW_ON_ERROR),
            json_decode($roster->reserves, true, 512, JSON_THROW_ON_ERROR));
        $actual = DB::table('team_roster_locks')
            ->where('roster_reference', self::reference($participant->id, (int) $roster->revision))
            ->where('team_id', $participant->participant_id)->whereNull('released_at')
            ->lockForUpdate()->pluck('user_id')->map(fn ($id) => (int) $id)->all();
        sort($expected);
        sort($actual);
        if ($expected !== $actual) {
            $this->fail('تعهد رسمی ترکیب بازیکنان کامل نیست.');
        }
    }

    /**
     * Only the trusted sporting-cycle transaction may release a free,
     * prize-free competition. Financial settlements are deliberately not inferred
     * from status alone; paid competition support belongs to phase 07.
     */
    public function releaseFreeFinished(Competition $competition): void
    {
        $this->requireTransaction();
        $competition = Competition::query()->lockForUpdate()->findOrFail($competition->id);
        if (!$competition->is_team || (int) $competition->status !== CompetitionStatus::FINISHED
            || !$competition->end_at || !is_numeric($competition->entry_price)
            || (float) $competition->entry_price !== 0.0 || $competition->totalPrizesAmount() > 0
            || $competition->orders()->exists()
            || DB::table('frozen_assets')->where('competition_id', $competition->id)->exists()) {
            $this->fail('تعهدات مسابقه هنوز قابل آزادسازی نیست.');
        }

        $this->releaseFinishedRosters($competition);
    }

    public function releasePaidFinished(Competition $competition): void
    {
        $this->requireTransaction();
        $competition = Competition::query()->lockForUpdate()->findOrFail($competition->id);
        $this->releaseFinanciallyCleared($competition);
    }

    /** Either award or fee settlement may finish first. Release only after both are cleared. */
    public function releaseFinanciallyCleared(Competition $competition): void
    {
        $this->requireTransaction();
        $competition = Competition::query()->lockForUpdate()->findOrFail($competition->id);
        $settlement = DB::table('team_competition_settlements')->where('competition_id', $competition->id)->lockForUpdate()->first();
        if (!$competition->is_team || (int) $competition->status !== CompetitionStatus::FINISHED || !$competition->end_at
            || $competition->orders()->exists()
            || DB::table('frozen_assets')->where('competition_id', $competition->id)->exists()) {
            $this->fail('تعهدات مالی مسابقه هنوز قابل آزادسازی نیست.');
        }
        if ($competition->totalPrizesAmount() > 0) {
            $fund = DB::table('team_competition_award_funds')->where('competition_id', $competition->id)->lockForUpdate()->first();
            if (!$fund || $fund->status !== 'distributed') {
                return;
            }
            app(TeamCompetitionAwardFunding::class)->assertFunded($competition, 'distributed');
            $distribution = DB::table('team_competition_award_distributions')->where('competition_id', $competition->id)->lockForUpdate()->first();
            if (!$distribution || (int) $distribution->amount !== (int) $fund->amount) {
                $this->fail('سابقه توزیع جایزه معتبر نیست.');
            }
        }
        if ((int) $competition->entry_price > 0) {
            if (!$settlement || !in_array($settlement->policy, ['return_to_origin', 'organizer_revenue'], true) || !$settlement->completed_at) {
                return;
            }
            if ($settlement->policy === 'organizer_revenue') {
                app(TeamCompetitionSettlement::class)->assertRevenue($competition, $settlement);
            }
            foreach ($competition->participants()->orderBy('id')->lockForUpdate()->get() as $participant) {
                app(TeamCompetitionPayment::class)->assertSettled($competition, $participant);
            }
        }
        $this->releaseFinishedRosters($competition);
    }

    private function releaseFinishedRosters(Competition $competition): void
    {
        foreach ($competition->participants()->orderBy('id')->lockForUpdate()->get() as $participant) {
            if (!$participant->isTeam()) {
                $this->fail('شرکت‌کننده تیمی معتبر نیست.');
            }
            $references = DB::table('team_competition_roster_revisions')
                ->where('participant_id', $participant->id)->pluck('revision')
                ->map(fn ($revision) => self::reference($participant->id, (int) $revision))->all();
            $team = Team::query()->findOrFail($participant->participant_id);
            $rows = DB::table('team_roster_locks')->where('team_id', $team->id)
                ->whereIn('roster_reference', $references)->whereNull('released_at')
                ->orderBy('user_id')->lockForUpdate()->get();
            foreach ($rows as $row) {
                $this->locks->release(User::withTrashed()->findOrFail($row->user_id), $team, $row->roster_reference);
            }
        }
    }

    private function requireTransaction(): void
    {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException('Official competition commitments require a trusted domain transaction.');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['roster' => $message]);
    }
}

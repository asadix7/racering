<?php

namespace App\Services\Competition;

use App\Enums\CompetitionStatus;
use App\Enums\TeamCaptainPermission;
use App\Enums\UserRestrictionType;
use App\Models\Competition\Competition;
use App\Models\Game;
use App\Models\Participant;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamMembershipConditions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class TeamCompetitionRoster
{
    public function __construct(private TeamMembershipConditions $conditions)
    {
    }

    /** Test-only. Immutable revisions, independent of subsequent membership changes. */
    public function replace(User $actor, Team $team, Competition $competition, Participant $participant,
        array $starters, array $reserves, int $expectedRevision): int
    {
        return $this->amend($actor, $team, $competition, $participant, $starters, $reserves, $expectedRevision, null);
    }

    /** Explicit organizer exception, never an owner/captain deadline bypass. */
    public function replaceException(User $actor, Team $team, Competition $competition, Participant $participant,
        array $starters, array $reserves, int $expectedRevision, string $reason): int
    {
        $reason = trim($reason);
        Validator::make(['reason' => $reason], ['reason' => ['required', 'string', 'max:2000']])->validate();
        return $this->amend($actor, $team, $competition, $participant, $starters, $reserves, $expectedRevision, $reason);
    }

    private function amend(User $actor, Team $team, Competition $competition, Participant $participant,
        array $starters, array $reserves, int $expectedRevision, ?string $reason): int
    {
        if (!$actor->exists || !$team->exists
            || !$competition->exists || !$participant->exists) {
            throw new AuthorizationException();
        }

        $validated = Validator::make(['starters' => $starters, 'reserves' => $reserves], [
            'starters' => ['required', 'array', 'list', 'max:65535'],
            'reserves' => ['present', 'array', 'list', 'max:65535'],
            'starters.*' => ['required', 'integer', 'min:1', 'distinct'],
            'reserves.*' => ['required', 'integer', 'min:1', 'distinct'],
        ])->validate();
        $starters = array_map('intval', $validated['starters']);
        $reserves = array_map('intval', $validated['reserves']);
        $ids = array_merge($starters, $reserves);
        if (count(array_unique($ids)) !== count($ids)) {
            $this->fail('بازیکن تکراری در ترکیب مجاز نیست.');
        }

        return DB::transaction(function () use ($actor, $team, $competition, $participant, $starters, $reserves, $ids, $expectedRevision, $reason): int {
            $game = app(TeamCompetitionObligations::class)->lockGame(Game::findOrFail($team->game_id));
            $users = User::query()->whereIn('id', array_unique(array_merge($ids, [$actor->id])))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $actor = $users->get($actor->id);
            if (!$actor) {
                throw new AuthorizationException();
            }
            $team = Team::query()->lockForUpdate()->findOrFail($team->id);
            $competition = Competition::query()->lockForUpdate()->findOrFail($competition->id);
            $participant = Participant::query()->lockForUpdate()->findOrFail($participant->id);
            if ($reason === null) {
                Gate::forUser($actor)->authorize('hasCaptainCapability', [$team, TeamCaptainPermission::RegisterCompetition]);
            } elseif ((int) $actor->id !== (int) $competition->user_id) {
                throw new AuthorizationException();
            }
            if ($actor->inactive || $actor->isFullyBlocked() || $actor->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK)) {
                throw new AuthorizationException();
            }
            if (!$participant->isTeam() || (int) $participant->participant_id !== (int) $team->id
                || (int) $participant->competition_id !== (int) $competition->id
                || (int) $participant->getRawOriginal('status') !== 1) {
                $this->fail('شرکت‌کننده متعلق به این تیم و مسابقه نیست یا فعال نیست.');
            }
            if (!$team->isActive() || !$game->teams_enabled || !$game->publish
                || (int) $team->game_id !== (int) $game->id
                || (int) $competition->game_id !== (int) $game->id || !$competition->is_team
                || !$competition->isVisible() || $competition->is_fake
                || !$competition->registration_deadline || !$competition->start_at
                || $competition->end_at !== null
                || !is_numeric($competition->entry_price)
                || ((float) $competition->entry_price !== 0.0 && !DB::table('team_competition_payments')
                    ->where('participant_id', $participant->id)->where('status', 'held')->exists())
               ) {
                $this->fail('مهلت ثبت یا تغییر ترکیب پایان یافته یا مسابقه معتبر نیست.');
            }
            app(TeamCompetitionAwardFunding::class)->assertFunded($competition);
            $closed = Carbon::parse($competition->registration_deadline)->lte(now());
            if ($reason === null) {
                if ($closed || (int) $competition->status !== CompetitionStatus::SIGNING_UP
                    || Carbon::parse($competition->start_at)->lte(now()) || !$competition->canViewPrivateCompetition($actor)) {
                    $this->fail('مهلت تغییر ترکیب پایان یافته است.');
                }
            } else {
                if (!$closed || !in_array((int) $competition->status, [CompetitionStatus::SIGNING_UP,
                    CompetitionStatus::IN_PROGRESS, CompetitionStatus::BREAK_TIME], true)
                    || $expectedRevision < 1) {
                    $this->fail('شرایط تغییر استثنایی ترکیب برقرار نیست.');
                }
                // A match already underway may have used the old official roster.
                // Block amendments until its result/dispute is finalized; never rewrite appearances.
                foreach ([$competition->CompetitionEliminationMatches(), $competition->CompetitionGroupMatches(),
                    $competition->CompetitionLeagueMatches()] as $matches) {
                    $open = $matches->where(fn ($q) => $q->where('host_id', $participant->id)
                        ->orWhere('guest_id', $participant->id))->whereNull('end_at')
                        ->where(fn ($q) => $q->where('start_at', '<=', now())
                            ->orWhereIn('status', [2, 3, 4, 6]))->exists();
                    if ($open) {
                        $this->fail('ابتدا نتیجه بازی در جریان یا مورد اعتراض را تعیین تکلیف کنید.');
                    }
                }
            }
            if (count($starters) !== (int) $competition->team_starter_count
                || $competition->team_reserve_count === null
                || count($reserves) > (int) $competition->team_reserve_count) {
                $this->fail('تعداد بازیکنان اصلی یا ذخیره معتبر نیست.');
            }
            $members = DB::table('team_memberships')->where('team_id', $team->id)
                ->where('game_id', $game->id)->whereIn('user_id', $ids)->lockForUpdate()->pluck('user_id')
                ->map(fn ($id) => (int) $id)->all();
            foreach ($ids as $id) {
                $user = $users->get($id);
                if (!in_array($id, $members, true) || !$user || $user->inactive || $user->isFullyBlocked()
                    || !app(\App\Services\Team\Finance\TeamMembershipValidity::class)->permits($team, (int) $id)
                    || $user->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK)) {
                    $this->fail('تمام بازیکنان باید اعضای فعال و مجاز تیم باشند.');
                }
                $this->conditions->assertEligible($user, $game, $team);
            }

            // Serialize revisions via participant lock; prevent stale editor overwrites.
            $latest = DB::table('team_competition_roster_revisions')->where('participant_id', $participant->id)
                ->orderByDesc('revision')->lockForUpdate()->first();
            $revision = (int) ($latest->revision ?? 0);
            if ($revision !== $expectedRevision) {
                $this->fail('ترکیب تغییر کرده است؛ اطلاعات جدید را دریافت کنید.');
            }
            if ($latest && json_decode($latest->starters, true) === $starters
                && json_decode($latest->reserves, true) === $reserves) {
                app(TeamCompetitionObligations::class)->assertOfficial($participant, $latest);
                return $revision;
            }
            app(TeamCompetitionObligations::class)->replace($participant, $team, $revision + 1, $ids, $latest);
            DB::table('team_competition_roster_revisions')->insert([
                'participant_id' => $participant->id, 'actor_id' => $actor->id,
                'exception_reason' => $reason,
                'revision' => $revision + 1, 'starters' => json_encode($starters, JSON_THROW_ON_ERROR),
                'reserves' => json_encode($reserves, JSON_THROW_ON_ERROR), 'created_at' => now(),
            ]);

            return $revision + 1;
        }, 3);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['roster' => $message]);
    }
}

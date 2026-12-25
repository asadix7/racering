<?php

namespace App\Services\Competition;

use App\Enums\CompetitionStatus;
use App\Enums\MatchStatus;
use App\Enums\TeamCaptainPermission;
use App\Enums\UserRestrictionType;
use App\Models\Competition\Competition;
use App\Models\Participant;
use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Grouping\GroupMatch;
use App\Models\Competition\Leauge\LeagueMatch;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class TeamMatchProposals
{
    /** Match result authority is explicit and independent of registration. */
    public function mayRepresent(User $actor, Competition $competition, Participant $side): bool
    {
        if (!$side->isTeam() || (int) $side->competition_id !== (int) $competition->id
            || !in_array((int) $side->getRawOriginal('status'), [1, 2, 3], true)) {
            return false;
        }
        $team = Team::query()->lockForUpdate()->find($side->participant_id);
        return $team && (int) $team->game_id === (int) $competition->game_id
            && Gate::forUser($actor)->allows('hasCaptainCapability', [$team, TeamCaptainPermission::ManageMatchResults]);
    }

    public function authorizeSide(User $actor, Competition $competition, Participant $side): void
    {
        if ($actor->inactive || $actor->isFullyBlocked()
            || $actor->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK)
            || !$this->mayRepresent($actor, $competition, $side)) {
            throw new AuthorizationException();
        }
    }

    public function propose(User $actor, Matches|GroupMatch|LeagueMatch $match, Participant $side, int $hostScore, int $guestScore,
        array $hostPlayers, array $guestPlayers): int
    {
        $kind = TeamMatchService::kind($match);
        if (min($hostScore, $guestScore) < 0 || max($hostScore, $guestScore) > 255
            || ($kind === 'elimination' && $hostScore === $guestScore)) {
            $this->fail('نتیجه معتبر نیست.');
        }

        return $this->withMatch($actor, $match, function (User $actor, Competition $competition, Matches|GroupMatch|LeagueMatch $match) use ($side, $kind, $hostScore, $guestScore, $hostPlayers, $guestPlayers): int {
            if (!in_array($side->id, [$match->host_id, $match->guest_id], true)) {
                throw new AuthorizationException();
            }
            $side = Participant::query()->lockForUpdate()->findOrFail($side->id);
            $this->authorizeSide($actor, $competition, $side);
            $other = Participant::query()->findOrFail($side->id === $match->host_id ? $match->guest_id : $match->host_id);
            if (!$other->isTeam() || (int) $other->competition_id !== (int) $competition->id
                || $side->participant_id === $other->participant_id
                || $this->mayRepresent($actor, $competition, $other)) {
                throw new AuthorizationException();
            }
            if (DB::table('team_match_result_proposals')->where('match_kind', $kind)->where('match_id', (string) $match->id)->exists()) {
                $this->fail('پیشنهاد قبلی باید تعیین تکلیف شود.');
            }
            $seen = [];
            foreach ([[$match->host_id, $hostPlayers], [$match->guest_id, $guestPlayers]] as [$id, $players]) {
                $roster = DB::table('team_competition_roster_revisions')->where('participant_id', $id)
                    ->orderByDesc('revision')->lockForUpdate()->first();
                if (!$roster || !array_is_list($players) || count($players) !== (int) $competition->team_starter_count
                    || !$players || count(array_filter($players, 'is_int')) !== count($players)
                    || count(array_unique($players)) !== count($players)) {
                    $this->fail('ترکیب حاضر معتبر نیست.');
                }
                app(TeamCompetitionObligations::class)->assertOfficial(Participant::query()->findOrFail($id), $roster);
                $eligible = array_merge(json_decode($roster->starters, true), json_decode($roster->reserves, true));
                if (array_diff($players, $eligible) || array_intersect($seen, $players)) {
                    $this->fail('بازیکن خارج از ترکیب رسمی است.');
                }
                $seen = array_merge($seen, $players);
            }
            return DB::table('team_match_result_proposals')->insertGetId([
                'match_kind' => $kind, 'match_id' => (string) $match->id,
                'proposer_participant_id' => $side->id, 'actor_id' => $actor->id,
                'payload' => json_encode(['host_score' => $hostScore, 'guest_score' => $guestScore,
                    'host_players' => $hostPlayers, 'guest_players' => $guestPlayers], JSON_THROW_ON_ERROR),
                'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    public function reject(User $actor, Matches|GroupMatch|LeagueMatch $match, int $proposalId, string $reason): void
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 2000) {
            $this->fail('دلیل اعتراض الزامی است.');
        }
        $this->withMatch($actor, $match, function (User $actor, Competition $competition, Matches|GroupMatch|LeagueMatch $match) use ($proposalId, $reason): void {
            $proposal = DB::table('team_match_result_proposals')->where('id', $proposalId)
                ->where('match_kind', TeamMatchService::kind($match))->where('match_id', (string) $match->id)
                ->lockForUpdate()->first();
            if (!$proposal || $proposal->status !== 'pending'
                || !in_array($proposal->proposer_participant_id, [$match->host_id, $match->guest_id], true)) {
                $this->fail('پیشنهاد نتیجه معتبر نیست.');
            }
            $opponent = Participant::query()->findOrFail($proposal->proposer_participant_id === $match->host_id ? $match->guest_id : $match->host_id);
            $this->authorizeSide($actor, $competition, $opponent);
            $proposer = Participant::query()->findOrFail($proposal->proposer_participant_id);
            if ((int) $proposal->actor_id === (int) $actor->id || $this->mayRepresent($actor, $competition, $proposer)) {
                throw new AuthorizationException();
            }
            DB::table('team_match_result_proposals')->where('id', $proposalId)->update([
                'status' => 'disputed', 'reason' => $reason, 'responder_id' => $actor->id, 'updated_at' => now(),
            ]);
        });
    }

    private function withMatch(User $actor, Matches|GroupMatch|LeagueMatch $match, callable $action): mixed
    {
        if (!app()->environment('testing') || !$actor->exists || !$match->exists) {
            throw new AuthorizationException();
        }
        return DB::transaction(function () use ($actor, $match, $action) {
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $competition = Competition::query()->lockForUpdate()->findOrFail($match->competition_id);
            $match = $match->newQuery()->lockForUpdate()->whereKey($match->getKey())->firstOrFail();
            if (!$competition->is_team || !$competition->isVisible() || $competition->is_fake
                || (int) $match->competition_id !== (int) $competition->id
                || (int) $competition->status !== CompetitionStatus::IN_PROGRESS || $competition->end_at !== null
                || !$competition->registration_deadline || Carbon::parse($competition->registration_deadline)->isFuture()
                || !$competition->start_at || Carbon::parse($competition->start_at)->isFuture()
                || !$match->start_at || Carbon::parse($match->start_at)->isFuture() || $match->end_at !== null
                || (int) $match->getRawOriginal('status') === MatchStatus::CANCELED->value
                || !$match->host_id || !$match->guest_id || $match->host_id === $match->guest_id) {
                $this->fail('بازی قابل ثبت پیشنهاد نیست.');
            }
            return $action($actor, $competition, $match);
        }, 3);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['match' => $message]);
    }
}

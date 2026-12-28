<?php

namespace App\Services\Competition;

use App\Enums\CompetitionAdminPermission;
use App\Enums\CompetitionStatus;
use App\Enums\MatchStatus;
use App\Enums\UserRestrictionType;
use App\Models\Competition\Competition;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Grouping\GroupMatch;
use App\Models\Competition\Leauge\LeagueMatch;
use App\Models\Competition\Leauge\LeagueWeek;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Isolated, result settlement. No personal ranking or wallet writes. */
final class TeamMatchService
{
    public static function kind(Matches|GroupMatch|LeagueMatch $match): string
    {
        return match (true) {
            $match instanceof Matches => 'elimination',
            $match instanceof GroupMatch => 'group',
            $match instanceof LeagueMatch => 'league',
            default => throw new \InvalidArgumentException('Unsupported match model.'),
        };
    }

    public function settle(User $actor, Matches|GroupMatch|LeagueMatch $match, int $hostScore, int $guestScore,
        array $hostPlayers, array $guestPlayers): Matches|GroupMatch|LeagueMatch
    {
        return $this->settleInternal($actor, $match, $hostScore, $guestScore, $hostPlayers, $guestPlayers, null);
    }

    /** Only the opposite side of a locked pending proposal can finalize it. */
    public function acceptProposal(User $actor, Matches|GroupMatch|LeagueMatch $match, int $proposalId): Matches|GroupMatch|LeagueMatch
    {
        if (!$actor->exists || !$match->exists) {
            throw new AuthorizationException();
        }
        $proposal = DB::table('team_match_result_proposals')->where('id', $proposalId)
            ->where('match_kind', self::kind($match))->where('match_id', (string) $match->id)->first();
        if (!$proposal) {
            $this->fail('پیشنهاد نتیجه یافت نشد.');
        }
        $payload = json_decode($proposal->payload, true, 512, JSON_THROW_ON_ERROR);
        return $this->settleInternal($actor, $match, $payload['host_score'], $payload['guest_score'],
            $payload['host_players'], $payload['guest_players'], $proposalId);
    }

    private function settleInternal(User $actor, Matches|GroupMatch|LeagueMatch $match, int $hostScore, int $guestScore,
        array $hostPlayers, array $guestPlayers, ?int $proposalId): Matches|GroupMatch|LeagueMatch
    {
        if (!$actor->exists || !$match->exists) {
            throw new AuthorizationException();
        }
        $kind = self::kind($match);
        if (min($hostScore, $guestScore) < 0 || max($hostScore, $guestScore) > 255
            || ($kind === 'elimination' && $hostScore === $guestScore)) {
            $this->fail('نتیجه بازی معتبر نیست.');
        }

        return DB::transaction(function () use ($actor, $match, $kind, $hostScore, $guestScore, $hostPlayers, $guestPlayers, $proposalId): Matches|GroupMatch|LeagueMatch {
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $competition = Competition::query()->lockForUpdate()->findOrFail($match->competition_id);
            $match = $match->newQuery()->lockForUpdate()->whereKey($match->getKey())->firstOrFail();
            $admin = $competition->competitionAdmins()->active()->where('user_id', $actor->id)->lockForUpdate()->first();
            if ($actor->inactive || $actor->isFullyBlocked()
                || $actor->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK)
                || ($proposalId === null && (int) $competition->user_id !== (int) $actor->id
                    && !$admin?->hasPermission(CompetitionAdminPermission::SET_RESULT->value))) {
                throw new AuthorizationException();
            }
            if (!$competition->is_team || !$competition->isVisible() || $competition->is_fake
                || (int) $match->competition_id !== (int) $competition->id
                || (int) $competition->status !== CompetitionStatus::IN_PROGRESS
                || $competition->end_at !== null
                || !$competition->start_at || Carbon::parse($competition->start_at)->isFuture()
                || !$competition->registration_deadline || Carbon::parse($competition->registration_deadline)->isFuture()
                || $match->end_at !== null || !$match->start_at || Carbon::parse($match->start_at)->isFuture()
                || (int) $match->getRawOriginal('status') === MatchStatus::CANCELED->value
                || !$match->host_id || !$match->guest_id || $match->host_id === $match->guest_id) {
                $this->fail('این بازی تیمی قابل ثبت نتیجه نیست.');
            }
            if ($match instanceof LeagueMatch) {
                $week = $match->leagueWeeks;
                if (!$week || LeagueWeek::where('competition_id', $competition->id)->where('week', '<', $week->week)
                    ->whereHas('league_matches', fn ($query) => $query->whereNull('end_at'))->exists()) {
                    $this->fail('ابتدا هفته‌های قبلی لیگ را تکمیل کنید.');
                }
            }

            $proposal = DB::table('team_match_result_proposals')->where('match_kind', $kind)
                ->where('match_id', (string) $match->id)->lockForUpdate()->first();
            if ($proposalId !== null) {
                if (!$proposal || (int) $proposal->id !== $proposalId || $proposal->status !== 'pending'
                    || !in_array($proposal->proposer_participant_id, [$match->host_id, $match->guest_id], true)) {
                    $this->fail('پیشنهاد نتیجه دیگر قابل تایید نیست.');
                }
                $payload = json_decode($proposal->payload, true, 512, JSON_THROW_ON_ERROR);
                if ($payload['host_score'] !== $hostScore || $payload['guest_score'] !== $guestScore
                    || $payload['host_players'] !== $hostPlayers || $payload['guest_players'] !== $guestPlayers) {
                    $this->fail('پیشنهاد نتیجه تغییر کرده است.');
                }
                $opponentId = $proposal->proposer_participant_id === $match->host_id ? $match->guest_id : $match->host_id;
                $opponent = Participant::query()->findOrFail($opponentId);
                $proposer = Participant::query()->findOrFail($proposal->proposer_participant_id);
                app(TeamMatchProposals::class)->authorizeSide($actor, $competition, $opponent);
                if ((int) $proposal->actor_id === (int) $actor->id
                    || app(TeamMatchProposals::class)->mayRepresent($actor, $competition, $proposer)) {
                    throw new AuthorizationException();
                }
            }

            $participants = Participant::query()->whereIn('id', [$match->host_id, $match->guest_id])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $allPlayers = [];
            $teamIds = [];
            foreach ([[$match->host_id, $hostPlayers], [$match->guest_id, $guestPlayers]] as [$id, $players]) {
                $participant = $participants->get($id);
                if (!$participant || !$participant->isTeam() || !$participant->team
                    || (int) $participant->competition_id !== (int) $competition->id
                    || (int) $participant->team->game_id !== (int) $competition->game_id
                    || in_array((int) $participant->getRawOriginal('status'), [0, 4], true)) {
                    $this->fail('شرکت‌کننده تیمی معتبر نیست.');
                }
                app(TeamCompetitionPayment::class)->assertHeld($competition, $participant);
                $teamIds[] = (int) $participant->participant_id;
                $roster = DB::table('team_competition_roster_revisions')->where('participant_id', $id)
                    ->orderByDesc('revision')->lockForUpdate()->first();
                if (!$roster || !array_is_list($players) || count($players) !== (int) $competition->team_starter_count
                    || count($players) === 0 || count(array_filter($players, 'is_int')) !== count($players)
                    || count(array_unique($players)) !== count($players)) {
                    $this->fail('ترکیب حاضر در بازی معتبر نیست.');
                }
                app(TeamCompetitionObligations::class)->assertOfficial($participant, $roster);
                $eligible = array_merge(json_decode($roster->starters, true, 512, JSON_THROW_ON_ERROR),
                    json_decode($roster->reserves, true, 512, JSON_THROW_ON_ERROR));
                if (array_diff($players, $eligible) || array_intersect($players, $allPlayers)) {
                    $this->fail('بازیکنان باید در ترکیب رسمی همان تیم باشند.');
                }
                $allPlayers = array_merge($allPlayers, $players);
                DB::table('team_match_appearances')->insert([
                    'match_kind' => $kind, 'match_id' => (string) $match->id,
                    'roster_revision_id' => $roster->id, 'player_ids' => json_encode($players, JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
            }
            if (count(array_unique($teamIds)) !== 2) {
                $this->fail('تیم نمی‌تواند با خودش مسابقه دهد.');
            }
            $match->forceFill([
                'host_score' => $hostScore, 'guest_score' => $guestScore,
                'winner' => $hostScore === $guestScore ? 'tie' : ($hostScore > $guestScore ? $match->host_id : $match->guest_id),
                'status' => MatchStatus::FINISHED->value, 'end_at' => now(),
            ])->saveQuietly();

            app(TeamSportingRanking::class)->record($competition, $match, $actor);

            if ($proposal && in_array($proposal->status, ['pending', 'disputed'], true)) {
                DB::table('team_match_result_proposals')->where('id', $proposal->id)->update([
                    'status' => $proposalId !== null ? 'accepted' : 'resolved',
                    'responder_id' => $proposal->status === 'disputed' ? $proposal->responder_id : $actor->id,
                    'resolved_by' => $actor->id, 'updated_at' => now(),
                ]);
            }
            if ($competition->is_public) {
                app(\App\Services\Team\TeamFollowerEvents::class)->enqueue('result', $kind.':'.$match->id, (int) $actor->id);
            }
            DB::afterCommit(function () use ($competition, $match): void {
                rescue(function () use ($competition,$match): void {
                    $refresh = app(\App\Services\Team\TeamRealtime::class);
                    foreach ([$match->host?->team,$match->guest?->team] as $team) {
                        if (!$team) continue;
                        $refresh->teamChanged($team);
                        if ($competition->is_public && $competition->isVisible() && !$competition->is_fake) {
                            $refresh->publicChanged($team);
                        }
                    }
                });
                try {
                    app(TeamMatchNotifications::class)->send($competition, $match, 'result');
                } catch (\Throwable $exception) {
                    report($exception);
                }
            });

            return $match;
        }, 3);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['match' => $message]);
    }
}

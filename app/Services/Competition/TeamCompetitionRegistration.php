<?php

namespace App\Services\Competition;

use App\Enums\CompetitionStatus;
use App\Enums\ParticipantStatus;
use App\Enums\TeamCaptainPermission;
use App\Enums\UserRestrictionType;
use App\Models\Competition\Competition;
use App\Models\Game;
use App\Models\Participant;
use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Phase 06.2a: internal, free enrollment. No routes, payments,
 * individual registration events are activated; official roster locks are atomic.
 */
final class TeamCompetitionRegistration
{
    public function register(User $actor, Team $team, Competition $competition, array $starters, array $reserves = []): Participant
    {
        return $this->enroll($actor, $team, $competition, $starters, $reserves, null);
    }

    /** Explicit consent to an exact quoted cash-wallet amount and refund policy. */
    public function registerPaid(User $actor, Team $team, Competition $competition, array $starters,
        array $reserves, int $quotedAmount, int $quotedRefundPercentage): Participant
    {
        return $this->enroll($actor, $team, $competition, $starters, $reserves, [$quotedAmount, $quotedRefundPercentage]);
    }

    /** Separate explicit funding choice; ordinary registration permission cannot spend team funds. */
    public function registerTeamFunded(User $actor, Team $team, Competition $competition, array $starters,
        array $reserves, int $quotedAmount, int $quotedRefundPercentage): Participant
    {
        return $this->enroll($actor, $team, $competition, $starters, $reserves, [$quotedAmount, $quotedRefundPercentage], true);
    }

    private function enroll(User $actor, Team $team, Competition $competition, array $starters,
        array $reserves, ?array $quote, bool $fromTeam = false): Participant
    {
        if (!$actor->exists || !$team->exists || !$competition->exists) {
            throw new AuthorizationException();
        }

        $validated = \Illuminate\Support\Facades\Validator::make(['starters' => $starters, 'reserves' => $reserves], [
            'starters' => ['required', 'array', 'list', 'max:65535'],
            'reserves' => ['present', 'array', 'list', 'max:65535'],
            'starters.*' => ['required', 'integer', 'min:1', 'distinct'],
            'reserves.*' => ['required', 'integer', 'min:1', 'distinct'],
        ])->validate();
        $starters = array_map('intval', $validated['starters']);
        $reserves = array_map('intval', $validated['reserves']);

        return DB::transaction(function () use ($actor, $team, $competition, $starters, $reserves, $quote, $fromTeam): Participant {
            // Game -> actor -> team -> competition, consistent with team membership writes.
            $game = app(TeamCompetitionObligations::class)->lockGame(Game::findOrFail($team->game_id));
            // Lock all roster users in stable order before the team, also used by roster edits.
            $ids = array_merge([$actor->id], array_filter(array_merge($starters, $reserves), fn ($id) => is_int($id) || is_string($id)));
            $actor = User::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id')->get($actor->id);
            if (!$actor) {
                throw new AuthorizationException();
            }
            $team = Team::query()->lockForUpdate()->findOrFail($team->id);
            $competition = Competition::query()->lockForUpdate()->findOrFail($competition->id);

            Gate::forUser($actor)->authorize('hasCaptainCapability', [$team, TeamCaptainPermission::RegisterCompetition]);
            if ($actor->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK)) {
                throw new AuthorizationException();
            }

            if (!$game->teams_enabled || !$game->publish || !$team->isActive()
                || (int) $team->game_id !== (int) $game->id
                || (int) $competition->game_id !== (int) $game->id) {
                $this->fail('تیم و مسابقه باید به یک بازی فعال و مجاز تعلق داشته باشند.');
            }

            if (!$competition->is_team || $competition->is_fake || !$competition->isVisible()
                || !$competition->canViewPrivateCompetition($actor)
                || (int) $competition->status !== CompetitionStatus::SIGNING_UP
                || !$competition->start_at || $competition->start_at->lte(now())
                || !$competition->registration_deadline
                || Carbon::parse($competition->registration_deadline)->lte(now())
                || $competition->end_at !== null
                || (int) $competition->team_starter_count < 1
                || $competition->team_reserve_count === null
                || $competition->team_refund_percentage === null) {
                $this->fail('مسابقه برای ثبت‌نام تیمی آماده نیست.');
            }

            $amount = (string) $competition->entry_price;
            if (!preg_match('/\\A(?:0|[1-9][0-9]{0,12})\\z/', $amount)
                || ($quote === null ? (int) $amount !== 0
                    : ((int) $amount < 1 || $quote !== [(int) $amount, (int) $competition->team_refund_percentage]))
                || (int) $competition->team_refund_percentage > 100
                || $competition->retryChances() || $competition->restrictions()->exists()
                || $competition->bans()->exists()) {
                $this->fail('مبلغ یا قانون استرداد تغییر کرده یا مسابقه دارای شرایط پشتیبانی‌نشده است.');
            }

            app(TeamCompetitionAwardFunding::class)->assertFunded($competition);
            $participants = $competition->participants();
            if ((clone $participants)->where('participant_type', '!=', $team->getMorphClass())->exists()) {
                $this->fail('مسابقه دارای شرکت‌کننده انفرادی است.');
            }

            if ((clone $participants)->where('participant_type', $team->getMorphClass())
                ->where('participant_id', $team->id)->exists()) {
                $this->fail('این تیم قبلاً ثبت‌نام کرده است.');
            }

            if ($competition->remainingCapacity() <= 0) {
                $this->fail('ظرفیت مسابقه تکمیل شده است.');
            }

            $participant = $participants->create([
                'participant_type' => $team->getMorphClass(),
                'participant_id' => $team->id,
                'status' => ParticipantStatus::AWAITING,
                'quota' => 1,
            ]);
            if ($quote !== null) {
                app(TeamCompetitionPayment::class)->charge($actor, $competition, $participant, $quote[0], $quote[1], $fromTeam);
            }
            app(TeamCompetitionRoster::class)->replace($actor, $team, $competition, $participant, $starters, $reserves, 0);

            if ($competition->is_public) {
                app(\App\Services\Team\TeamFollowerEvents::class)->enqueue('registration', (string) $participant->id, (int) $actor->id);
            }

            return $participant;
        }, 3);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['competition' => $message]);
    }
}

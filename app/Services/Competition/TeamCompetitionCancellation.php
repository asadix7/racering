<?php

namespace App\Services\Competition;

use App\Enums\CompetitionStatus;
use App\Enums\ParticipantStatus;
use App\Enums\UserRestrictionType;
use App\Models\Competition\Competition;
use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamRosterLocks;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Test-only, organizer cancellation before kickoff. Entire settlement is atomic. */
final class TeamCompetitionCancellation
{
    public function cancel(User $actor, Competition $competition, string $reason): array
    {
        $reason = trim($reason);
        if (!$actor->exists || !$competition->exists) {
            throw new AuthorizationException();
        }
        if ($reason === '' || mb_strlen($reason) > 2000) {
            $this->fail('دلیل لغو مسابقه الزامی است.');
        }

        return DB::transaction(function () use ($actor, $competition, $reason): array {
            $game = app(TeamCompetitionObligations::class)->lockGame(Game::findOrFail($competition->game_id));
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $competition = Competition::query()->lockForUpdate()->findOrFail($competition->id);
            if ((int) $actor->id !== (int) $competition->user_id || $actor->inactive || $actor->isFullyBlocked()
                || $actor->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK)) {
                throw new AuthorizationException();
            }
            if (!$competition->is_team || (int) $competition->game_id !== (int) $game->id || $competition->is_fake) {
                $this->fail('مسابقه تیمی معتبر نیست.');
            }
            $existing = DB::table('team_competition_cancellations')->where('competition_id', $competition->id)->lockForUpdate()->first();
            if ($existing) {
                if ((int) $competition->status !== CompetitionStatus::CANCELED || !$competition->end_at
                    || $existing->reason !== $reason) {
                    $this->fail('لغو قبلی با درخواست فعلی سازگار نیست.');
                }
                $participants = $competition->participants()->orderBy('id')->lockForUpdate()->get();
                $total = 0;
                foreach ($participants as $participant) {
                    if (!$participant->isTeam() || (int) $participant->getRawOriginal('status') !== ParticipantStatus::CANCELED) {
                        $this->fail('وضعیت لغو شرکت‌کننده ناسازگار است.');
                    }
                    $payment = DB::table('team_competition_payments')->where('participant_id', $participant->id)->lockForUpdate()->first();
                    if ($payment && $payment->status !== 'canceled') {
                        $this->fail('تسویه لغو ناقص است.');
                    }
                    $amount = app(TeamCompetitionPayment::class)->refundCancellation($actor, $competition, $participant);
                    if ($total > PHP_INT_MAX - $amount) {
                        $this->fail('مجموع استرداد خارج از محدوده معتبر است.');
                    }
                    $total += $amount;
                }
                $rows = DB::table('team_competition_payments')->whereIn('participant_id', $participants->pluck('id'))->get();
                if ($rows->contains(fn ($row) => $row->status !== 'canceled'
                    || (int) $row->refunded_amount + (int) $row->cancellation_refunded_amount !== (int) $row->amount)) {
                    $this->fail('تسویه لغو ناقص است.');
                }
                app(TeamCompetitionAwardFunding::class)->refundCancellation($actor, $competition);
                return ['participants' => $competition->participants()->count(), 'refunded' => $total];
            }
            if (!$competition->isVisible() || (int) $competition->status !== CompetitionStatus::SIGNING_UP
                || $competition->end_at || !$competition->start_at || now()->gte($competition->start_at)
                || $competition->orders()->exists()
                || DB::table('frozen_assets')->where('competition_id', $competition->id)->exists()) {
                $this->fail('لغو در این وضعیت نیازمند تسویه تکمیلی است.');
            }
            // A draw is not a played match. Preserve the drawn schedule and
            // reject any started match, recorded appearance or result proposal.
            foreach ([$competition->CompetitionEliminationMatches(), $competition->CompetitionGroupMatches(),
                $competition->CompetitionLeagueMatches()] as $matches) {
                foreach ($matches->orderBy('id')->lockForUpdate()->get() as $match) {
                    $kind = TeamMatchService::kind($match);
                    if ($match->end_at !== null || ($match->start_at && \Illuminate\Support\Carbon::parse($match->start_at)->lte(now()))
                        || in_array((int) $match->getRawOriginal('status'), [2, 3, 4, 6], true)
                        || DB::table('team_match_appearances')->where('match_kind', $kind)->where('match_id', (string) $match->id)->exists()
                        || DB::table('team_match_result_proposals')->where('match_kind', $kind)->where('match_id', (string) $match->id)->exists()) {
                        $this->fail('لغو پس از شروع بازی نیازمند تسویه تکمیلی است.');
                    }
                }
            }
            $participants = $competition->participants()->orderBy('id')->lockForUpdate()->get();
            foreach ($participants as $participant) {
                if (!$participant->isTeam() || !in_array((int) $participant->getRawOriginal('status'),
                    [ParticipantStatus::AWAITING, ParticipantStatus::CANCELED], true)) {
                    $this->fail('شرکت‌کننده نامعتبر است.');
                }
            }
            DB::table('team_competition_cancellations')->insert([
                'competition_id' => $competition->id, 'actor_id' => $actor->id,
                'reason' => $reason, 'created_at' => now(),
            ]);
            $competition->forceFill(['status' => CompetitionStatus::CANCELED, 'end_at' => now()])->saveQuietly();
            app(TeamCompetitionAwardFunding::class)->refundCancellation($actor, $competition);
            $total = 0;
            foreach ($participants as $participant) {
                $team = Team::query()->lockForUpdate()->findOrFail($participant->participant_id);
                if ((int) $team->game_id !== (int) $game->id) {
                    $this->fail('تیم متعلق به بازی مسابقه نیست.');
                }
                $amount = app(TeamCompetitionPayment::class)->refundCancellation($actor, $competition, $participant);
                if ($total > PHP_INT_MAX - $amount) {
                    $this->fail('مجموع استرداد خارج از محدوده معتبر است.');
                }
                $total += $amount;
                $participant->forceFill(['status' => ParticipantStatus::CANCELED])->saveQuietly();
                $references = DB::table('team_competition_roster_revisions')->where('participant_id', $participant->id)
                    ->pluck('revision')->map(fn ($revision) => TeamCompetitionObligations::reference($participant->id, (int) $revision));
                foreach (DB::table('team_roster_locks')->where('team_id', $team->id)->whereIn('roster_reference', $references)
                    ->whereNull('released_at')->orderBy('user_id')->lockForUpdate()->get() as $row) {
                    app(TeamRosterLocks::class)->release(User::withTrashed()->findOrFail($row->user_id), $team, $row->roster_reference);
                }
            }
            return ['participants' => $participants->count(), 'refunded' => $total];
        }, 3);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['competition' => $message]);
    }
}

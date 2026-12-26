<?php

namespace App\Services\Competition;

use App\Enums\CompetitionStatus;
use App\Models\Competition\Competition;
use App\Models\Game;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Explicit superadmin resolution of retained fees. Other distributions need approved policy. */
final class TeamCompetitionSettlement
{
    public function returnToOrigin(User $actor, Competition $competition, string $reason): array
    {
        $reason = trim($reason);
        if (!$actor->exists || !$competition->exists || !config('teams.competition_full_return_settlement')) {
            throw new AuthorizationException();
        }
        if ($reason === '' || mb_strlen($reason) > 2000) {
            $this->fail('علت تسویه الزامی است.');
        }

        return DB::transaction(function () use ($actor, $competition, $reason): array {
            app(TeamCompetitionObligations::class)->lockGame(Game::findOrFail($competition->game_id));
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            if (!$actor->isSuperAdmin() || $actor->inactive || $actor->isFullyBlocked()) {
                throw new AuthorizationException();
            }
            $competition = Competition::query()->lockForUpdate()->findOrFail($competition->id);
            if (!$competition->is_team || $competition->is_fake || (int) $competition->status !== CompetitionStatus::FINISHED
                || !$competition->end_at || (int) $competition->entry_price < 1 || $competition->totalPrizesAmount() > 0
                || $competition->orders()->exists() || DB::table('frozen_assets')->where('competition_id', $competition->id)->exists()) {
                $this->fail('مسابقه برای این نوع تسویه آماده نیست.');
            }
            $existing = DB::table('team_competition_settlements')->where('competition_id', $competition->id)->lockForUpdate()->first();
            $participants = $competition->participants()->orderBy('id')->lockForUpdate()->get();
            if ($participants->isEmpty() || $participants->contains(fn ($p) => !$p->isTeam())) {
                $this->fail('شرکت‌کنندگان معتبر نیستند.');
            }
            if ($existing) {
                if ($existing->policy !== 'return_to_origin' || $existing->reason !== $reason || !$existing->completed_at) {
                    $this->fail('تسویه قبلی ناسازگار است.');
                }
                foreach ($participants as $participant) {
                    app(TeamCompetitionPayment::class)->assertSettled($competition, $participant);
                }
                return ['amount' => (int) $existing->amount, 'participants' => $participants->count()];
            }
            DB::table('team_competition_settlements')->insert([
                'competition_id' => $competition->id, 'actor_id' => $actor->id, 'policy' => 'return_to_origin',
                'reason' => $reason, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $total = 0;
            foreach ($participants as $participant) {
                $amount = app(TeamCompetitionPayment::class)->settleFinishedReturn($actor, $competition, $participant);
                if ($total > PHP_INT_MAX - $amount) {
                    $this->fail('مجموع تسویه خارج از محدوده معتبر است.');
                }
                $total += $amount;
            }
            DB::table('team_competition_settlements')->where('competition_id', $competition->id)->update([
                'amount' => $total, 'completed_at' => now(), 'updated_at' => now(),
            ]);
            app(TeamCompetitionObligations::class)->releasePaidFinished($competition);
            return ['amount' => $total, 'participants' => $participants->count()];
        }, 3);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['settlement' => $message]);
    }
}

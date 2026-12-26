<?php

namespace App\Services\Team;

use App\Enums\CompetitionStatus;
use App\Enums\ParticipantStatus;
use App\Models\Team;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Authoritative clearance. Caller holds the common settings/game and team locks. */
class TeamDissolutionGuard
{
    public function assertClear(Team $team): void
    {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException('Dissolution checks require a transaction.');
        }
        // Keep runtime gated until financial and prize settlement are integrated.
        if (!app()->environment('testing')) {
            $this->fail('Financial clearance is not enabled.');
        }

        if (DB::table('team_roster_locks')->where('team_id', $team->id)->whereNull('released_at')->lockForUpdate()->first(['id'])) {
            $this->fail('An official roster remains active.');
        }
        $wallet = DB::table('team_wallets')->where('team_id', $team->id)->lockForUpdate()->first();
        if ($wallet && ((int) $wallet->available !== 0 || (int) $wallet->reserved !== 0)) {
            $this->fail('Team wallet balance must be settled.');
        }
        if (DB::table('team_wallet_reservations')->where('team_id', $team->id)->where('status', 'reserved')->lockForUpdate()->first(['id'])) {
            $this->fail('A financial reservation remains active.');
        }
        // Refuse to discard an active paid entitlement even with zero wallet balance.
        if (DB::table('team_membership_periods as p')
            ->join('team_memberships as m', 'm.id', '=', 'p.membership_id')
            ->where('p.team_id', $team->id)->where('m.team_id', $team->id)
            ->where('p.ends_at', '>', now())->lockForUpdate()->first(['p.id'])) {
            $this->fail('A paid membership period remains active.');
        }

        $participants = DB::table('participants')->where('participant_type', $team->getMorphClass())
            ->where('participant_id', $team->id)->orderBy('id')->lockForUpdate()->get();
        foreach ($participants as $participant) {
            $competition = DB::table('competitions')->where('id', $participant->competition_id)->lockForUpdate()->first();
            if (!$competition || !$competition->is_team || (int) $competition->game_id !== (int) $team->game_id) {
                $this->fail('Competition history is inconsistent.');
            }
            $payment = DB::table('team_competition_payments')->where('participant_id', $participant->id)->lockForUpdate()->first();
            if ($payment && ($payment->status !== 'canceled'
                || (int) $payment->refunded_amount + (int) $payment->cancellation_refunded_amount !== (int) $payment->amount)) {
                $this->fail('Competition funds are not settled.');
            }
            if ((int) $participant->status === ParticipantStatus::CANCELED) {
                if ((string) $competition->entry_price !== '0' && !$payment) {
                    $this->fail('Paid competition history is missing.');
                }
                continue;
            }
            // Prize-bearing competitions require authoritative award settlement,
            // not merely a finished sporting status.
            if ((int) $competition->status !== CompetitionStatus::FINISHED || !$competition->end_at
                || (string) $competition->entry_price !== '0'
                || \App\Models\Competition\Competition::findOrFail($competition->id)->totalPrizesAmount() > 0) {
                $this->fail('Competition obligations are not settled.');
            }
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['team' => $message]);
    }
}

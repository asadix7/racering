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
    /** Read-only advisory summary; authoritative clearance is always rechecked under locks. */
    public function preview(Team $team): array
    {
        $wallet = DB::table('team_wallets')->where('team_id',$team->id)->first(['available','reserved']);
        return [
            'available'=>(int) ($wallet->available ?? 0),
            'reserved'=>(int) ($wallet->reserved ?? 0),
            'reservations'=>DB::table('team_wallet_reservations')->where('team_id',$team->id)->where('status','reserved')->count(),
            'rosters'=>DB::table('team_roster_locks')->where('team_id',$team->id)->whereNull('released_at')->count(),
            'periods'=>DB::table('team_membership_periods as p')->join('team_memberships as m','m.id','=','p.membership_id')
                ->where('p.team_id',$team->id)->where('m.team_id',$team->id)->where('p.ends_at','>',now())->count(),
            'competitions'=>DB::table('participants as p')->leftJoin('competitions as c','c.id','=','p.competition_id')
                ->where('p.participant_type',$team->getMorphClass())->where('p.participant_id',$team->id)
                ->where(fn ($q)=>$q->whereNull('c.id')->orWhere(fn ($q)=>$q->where('p.status','!=',ParticipantStatus::CANCELED)
                    ->where(fn ($q)=>$q->where('c.status','!=',CompetitionStatus::FINISHED)->orWhereNull('c.end_at'))))->count(),
        ];
    }

    public function assertClear(Team $team): void
    {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException('Dissolution checks require a transaction.');
        }

        if (DB::table('team_roster_locks')->where('team_id', $team->id)->whereNull('released_at')->lockForUpdate()->first(['id'])) {
            $this->fail('ترکیب رسمی فعال مانع انحلال تیم است.');
        }
        $wallet = DB::table('team_wallets')->where('team_id', $team->id)->lockForUpdate()->first();
        if ($wallet && ((int) $wallet->available !== 0 || (int) $wallet->reserved !== 0)) {
            $this->fail('ابتدا موجودی کیف پول تیم را تعیین تکلیف کنید.');
        }
        if (DB::table('team_wallet_reservations')->where('team_id', $team->id)->where('status', 'reserved')->lockForUpdate()->first(['id'])) {
            $this->fail('رزرو مالی فعال مانع انحلال تیم است.');
        }
        // Refuse to discard an active paid entitlement even with zero wallet balance.
        if (DB::table('team_membership_periods as p')
            ->join('team_memberships as m', 'm.id', '=', 'p.membership_id')
            ->where('p.team_id', $team->id)->where('m.team_id', $team->id)
            ->where('p.ends_at', '>', now())->lockForUpdate()->first(['p.id'])) {
            $this->fail('دوره عضویت پولی فعال مانع انحلال تیم است.');
        }

        $participants = DB::table('participants')->where('participant_type', $team->getMorphClass())
            ->where('participant_id', $team->id)->orderBy('id')->lockForUpdate()->get();
        foreach ($participants as $participant) {
            $competition = DB::table('competitions')->where('id', $participant->competition_id)->lockForUpdate()->first();
            if (!$competition || !$competition->is_team || (int) $competition->game_id !== (int) $team->game_id) {
                $this->fail('سوابق مسابقات تیم نیازمند بررسی است.');
            }
            $payment = DB::table('team_competition_payments')->where('participant_id', $participant->id)->lockForUpdate()->first();
            $settled = false;
            if ($payment && in_array($payment->status, ['settled', 'revenue_settled'], true)) {
                $settlement = DB::table('team_competition_settlements')->where('competition_id', $competition->id)->lockForUpdate()->first();
                if (!$settlement || !$settlement->completed_at || !in_array($settlement->policy, ['return_to_origin', 'organizer_revenue'], true)) {
                    $this->fail('تسویه مسابقه کامل نشده است.');
                }
                app(\App\Services\Competition\TeamCompetitionPayment::class)->assertSettled(
                    \App\Models\Competition\Competition::findOrFail($competition->id), \App\Models\Participant::findOrFail($participant->id));
                if ($settlement->policy === 'organizer_revenue') {
                    app(\App\Services\Competition\TeamCompetitionSettlement::class)->assertRevenue(
                        \App\Models\Competition\Competition::findOrFail($competition->id), $settlement);
                }
                $settled = true;
            }
            if ($payment && !$settled && ($payment->status !== 'canceled'
                || (int) $payment->refunded_amount + (int) $payment->cancellation_refunded_amount !== (int) $payment->amount)) {
                $this->fail('وجوه مسابقه هنوز تعیین تکلیف نشده‌اند.');
            }
            $awardFund = DB::table('team_competition_award_funds')->where('competition_id', $competition->id)->lockForUpdate()->first();
            $awardCleared = false;
            if ($awardFund && $awardFund->status === 'distributed') {
                $distribution = DB::table('team_competition_award_distributions')->where('competition_id', $competition->id)->lockForUpdate()->first();
                if (!$distribution || (int) $distribution->amount !== (int) $awardFund->amount) {
                    $this->fail('سوابق جوایز نیازمند بررسی است.');
                }
                app(\App\Services\Competition\TeamCompetitionAwardFunding::class)->assertFunded(
                    \App\Models\Competition\Competition::findOrFail($competition->id), 'distributed');
                $awardCleared = true;
            }
            if ((int) $participant->status === ParticipantStatus::CANCELED) {
                if ($awardFund && !in_array($awardFund->status, ['distributed', 'refunded'], true)) {
                    $this->fail('تعهدات جوایز هنوز تعیین تکلیف نشده‌اند.');
                }
                if ((string) $competition->entry_price !== '0' && !$payment) {
                    $this->fail('سابقه پرداخت مسابقه یافت نشد.');
                }
                continue;
            }
            // Prize-bearing competitions require authoritative award settlement,
            // not merely a finished sporting status.
            if ((int) $competition->status !== CompetitionStatus::FINISHED || !$competition->end_at
                || ((string) $competition->entry_price !== '0' && !$settled)
                || (\App\Models\Competition\Competition::findOrFail($competition->id)->totalPrizesAmount() > 0 && !$awardCleared)) {
                $this->fail('تعهدات مسابقه هنوز تعیین تکلیف نشده‌اند.');
            }
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['team' => $message]);
    }
}

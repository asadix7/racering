<?php

namespace App\Services\Team\Finance;

use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Read-only, bounded membership history. Never expose raw event details or wallet references. */
final class MembershipHistoryView
{
    private function periods()
    {
        return DB::table('team_membership_periods as p')
            ->join('teams as t','t.id','=','p.team_id')
            ->join('team_wallet_entries as c', function ($join) {
                $join->on('c.id','=','p.credit_id')->on('c.team_id','=','p.team_id')->where('c.kind','credit');
            })
            ->leftJoin('team_wallet_entries as r', function ($join) {
                $join->on('r.team_id','=','p.team_id')->where('r.kind','debit')
                    ->whereRaw("r.operation_key = CONCAT('membership-refund:', p.id)");
            });
    }

    private function columns(): array
    {
        return ['p.id','t.name as team_name','p.amount','p.starts_at','p.ends_at','p.created_at',
            'p.previous_period_id','r.amount as refunded_amount','r.created_at as refunded_at'];
    }

    public function personal(User $viewer): array
    {
        $periods = $this->periods()->where('p.user_id',$viewer->id)
            ->orderByDesc('p.id')->paginate(15,$this->columns(),'payments_page')->withQueryString();
        $events = DB::table('team_membership_events as e')->join('teams as t','t.id','=','e.team_id')
            ->where('e.user_id',$viewer->id)
            ->whereIn('e.event',['joined','left','kicked','transferred_out','transferred_in','expired_out',
                'membership_grace','membership_expired','membership_expiry_held','membership_became_free'])
            ->orderByDesc('e.id')->paginate(15,['t.name as team_name','e.event','e.created_at'],'history_page')->withQueryString();

        return compact('periods','events');
    }

    public function revenue(User $viewer, Team $team): array
    {
        Gate::forUser($viewer)->authorize('view',$team);
        $query = $this->periods()->where('p.team_id',$team->id);
        // Aggregate only membership credits and matching refund debits, not total wallet turnover.
        $totals = (clone $query)->selectRaw('COALESCE(SUM(c.amount),0) as gross, COALESCE(SUM(r.amount),0) as refunded')->first();
        $periods = $query->leftJoin('users as u','u.id','=','p.user_id')
            ->orderByDesc('p.id')->paginate(15,[...$this->columns(),'u.username as member_name'],'revenue_page')->withQueryString();

        return ['periods'=>$periods,'gross'=>(int) $totals->gross,'refunded'=>(int) $totals->refunded,
            'net'=>(int) $totals->gross-(int) $totals->refunded];
    }
}

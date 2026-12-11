<?php

namespace Tests\Characterization\Concerns;

use App\Models\FrozenAssets;
use App\Models\Order;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Tests\Support\Snapshot;

/**
 * Dumps every money-related row that belongs to the labelled users and competitions of MoneyFixtures.
 * Ids are replaced by labels ("buyer", "order#1"), so two runs produce identical output.
 */
trait RecordsLedger
{
    use Snapshot;

    /** @var array<string,array<int,string>> morph type => id => label */
    private array $labels = [];

    /** @param string[] $features */
    protected function assertLedger(string $scenario, array $features): void
    {
        $this->assertMatchesSnapshot("ledger/{$scenario}", $this->ledger(), $features);
    }

    private function ledger(): array
    {
        $userIds = [];
        $this->labels = [];
        foreach ($this->users as $label => $user) {
            $userIds[$user->id] = $label;
            $this->labels['User'][$user->id] = $label;
        }
        $competitionIds = [];
        foreach ($this->competitions as $label => $competition) {
            $competitionIds[$competition->id] = $label;
            $this->labels[morphName($competition)][$competition->id] = $label;
        }

        $orders = DB::table('orders')->whereIn('user_id', array_keys($userIds))->orderBy('id')->get();
        $this->number(morphName(Order::class), 'order', $orders);
        $transactions = DB::table('wallet_transactions')->whereIn('user_id', array_keys($userIds))->orderBy('id')->get();
        $this->number(morphName(WalletTransaction::class), 'transaction', $transactions);
        $frozen = DB::table('frozen_assets')->whereIn('user_id', array_keys($userIds))->orderBy('id')->get();
        $this->number(morphName(FrozenAssets::class), 'frozen', $frozen);
        $coupons = DB::table('competition_discount_codes')->whereIn('user_id', array_keys($userIds))->orderBy('id')->get();
        $this->number(morphName(\App\Models\CompetitionDiscountCode::class), 'coupon', $coupons);

        $ledger = [];

        foreach ($this->users as $label => $user) {
            $fresh = $user->fresh();
            $pro   = $fresh->meta()->where('key', 'isPro')->latest('id')->value('value');
            $ledger['users'][$label] = [
                'wallet'      => (int) $fresh->wallet,
                'gift_wallet' => (int) $fresh->getGiftWallet(),
                'is_VIP'      => (int) $fresh->is_VIP,
                'pro_until'   => $pro ? json_decode($pro, true)['expired_at'] ?? null : null,
            ];
        }

        $ledger['wallet_transactions'] = $transactions->map(fn ($t) => [
            'user'          => $userIds[$t->user_id],
            'type'          => (int) $t->type === WalletTransaction::CREDIT ? 'credit' : 'debit',
            'amount'        => $this->money($t->amount),
            'balance_after' => json_decode((string) $t->data, true)['walletBalance'] ?? null,
            'description'   => trim($t->description),
            'for'           => $this->ref($t->transactionable_type, $t->transactionable_id),
        ])->all();

        $ledger['frozen_assets'] = $frozen->map(fn ($f) => [
            'user'        => $userIds[$f->user_id],
            'type'        => $f->type,
            'status'      => (int) $f->status,
            'amount'      => $this->money($f->amount),
            'competition' => $competitionIds[$f->competition_id] ?? null,
        ])->all();

        $ledger['orders'] = $orders->map(fn ($o) => [
            'user'          => $userIds[$o->user_id],
            // raw column: reading Order::status can itself change it
            'status'        => (int) $o->status,
            'driver'        => $o->driver,
            'payed'         => $this->money($o->payed),
            'real_amount'   => $this->money($o->real_amount),
            'wallet_used'   => $this->money($o->wallet_used),
            'gift_withdraw' => $this->money($o->gift_withdraw),
            'payed_for'     => $o->payed_for ? $this->ref($o->payed_for, $o->payed_for_id) : null,
            'discount'      => $o->discount ? class_basename((string) $o->discount_type) : null,
        ])->all();

        $ledger['orderables'] = DB::table('orderables')->whereIn('order_id', $orders->pluck('id'))->orderBy('id')->get()
            ->map(fn ($row) => [
                'order'  => $this->ref(morphName(Order::class), $row->order_id),
                'target' => $this->ref($row->orderable_type, $row->orderable_id),
            ])->all();

        $ledger['financials'] = DB::table('financials')->whereIn('user_id', array_keys($userIds))->orderBy('id')->get()
            ->map(fn ($f) => $userIds[$f->user_id] . ' <- ' . $this->ref($f->financialable_type, $f->financialable_id))->all();

        $ledger['site_earn_log'] = DB::table('site_earn_log')->orderBy('id')->get()
            ->filter(fn ($e) => isset($this->labels[$e->earnable_type][$e->earnable_id]))
            ->map(fn ($e) => [
                'type'   => (int) $e->type,
                'amount' => $this->money($e->amount),
                'for'    => $this->ref($e->earnable_type, $e->earnable_id),
            ])->values()->all();

        $ledger['participants'] = DB::table('participants')->whereIn('competition_id', array_keys($competitionIds))->get()
            ->map(fn ($p) => [
                'competition' => $competitionIds[$p->competition_id],
                'user'        => $userIds[$p->participant_id] ?? $p->participant_type,
                'quota'       => (int) $p->quota,
                'status'      => (int) $p->status,
                'placement'   => is_null($p->placement) ? null : (int) $p->placement,
            ])->sortBy(fn ($p) => "{$p['competition']} {$p['user']} {$p['quota']}")->values()->all();

        $ledger['competitions'] = [];
        foreach ($this->competitions as $label => $competition) {
            $fresh = $competition->fresh();
            $ledger['competitions'][$label] = [
                'status'          => (int) $fresh->status,
                'approval_status' => (int) (is_object($fresh->approval_status) ? $fresh->approval_status->value : $fresh->approval_status),
            ];
        }

        $ledger['coupons'] = $coupons->map(fn ($c) => [
            'user'        => $userIds[$c->user_id],
            'competition' => $competitionIds[$c->competition_id] ?? null,
            'amount'      => $this->money($c->amount),
            'status'      => (int) $c->status,
        ])->all();

        return $ledger;
    }

    private function number(string $type, string $prefix, $rows): void
    {
        foreach ($rows->values() as $index => $row) {
            $this->labels[$type][$row->id] = $prefix . '#' . ($index + 1);
        }
    }

    private function ref(?string $type, $id): string
    {
        if (isset($this->labels[$type][$id])) {
            return $this->labels[$type][$id];
        }

        // a row the scenario deleted again, so it has no label any more
        return class_basename((string) $type) . ((int) $id === 0 ? '' : ':deleted');
    }

    private function money($value): int|float
    {
        $value = round((float) $value, 2);

        return $value == (int) $value ? (int) $value : $value;
    }
}

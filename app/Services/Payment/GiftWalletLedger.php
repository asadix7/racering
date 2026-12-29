<?php

namespace App\Services\Payment;

use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Internal primitive for authorized financial workflows, not an HTTP endpoint.
 * Callers must include related order/cash changes in the same outer transaction.
 * Meta remains the balance authority. No historical balances are fabricated.
 */
final class GiftWalletLedger
{
    private const SCALE = 1_000_000;
    private const MAX_DELTA = 999_999_999_999;
    private const MAX_UNITS = 999_999_999_999_999_999;

    public function post(User $user, int $delta, string $kind, string $reference, string $operationKey): object
    {
        $creditKinds = ['admin_credit', 'transfer_received', 'ticket_refund', 'failed_refund'];
        $debitKinds = ['admin_debit', 'ticket_spend'];

        if ($delta === 0 || $delta > self::MAX_DELTA || $delta < -self::MAX_DELTA
            || !in_array($kind, $delta > 0 ? $creditKinds : $debitKinds, true)
            || !preg_match('/\A[a-z0-9:_-]{1,100}\z/', $reference)
            || !preg_match('/\A[a-z0-9:_-]{1,100}\z/', $operationKey)) {
            throw new DomainException('Invalid gift wallet operation.');
        }

        return DB::transaction(function () use ($user, $delta, $kind, $reference, $operationKey) {
            $locked = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $query = DB::table('gift_wallet_transactions')->where('user_id', $locked->id);
            $existing = (clone $query)->where('operation_key', $operationKey)->lockForUpdate()->first();

            if ($existing) {
                if ((int) $existing->delta !== $delta || $existing->kind !== $kind
                    || $existing->reference !== $reference || $existing->operation_key !== $operationKey) {
                    throw new DomainException('Conflicting gift wallet operation.');
                }

                return $existing;
            }

            $rows = $locked->meta()->where('key', 'giftWallet')->lockForUpdate()->get();
            if ($rows->count() > 1) {
                throw new DomainException('Ambiguous legacy gift wallet balance.');
            }

            $meta = $rows->first();
            $before = $this->parseBalance((string) ($meta?->value ?? '0'));
            $after = $before + $delta * self::SCALE;
            if ($after < 0 || $after > self::MAX_UNITS) {
                throw new DomainException('Gift wallet balance outside supported range.');
            }

            $balance = $this->formatBalance($after);
            $meta ??= $locked->meta()->make(['key' => 'giftWallet']);
            $meta->value = $balance;
            $meta->save();

            $id = DB::table('gift_wallet_transactions')->insertGetId([
                'user_id' => $locked->id,
                'delta' => $delta,
                'balance_before' => $this->formatBalance($before),
                'balance_after' => $balance,
                'kind' => $kind,
                'reference' => $reference,
                'operation_key' => $operationKey,
                'created_at' => now(),
            ]);

            return DB::table('gift_wallet_transactions')->where('id', $id)->first();
        });
    }

    /** Retain existing fractional balance, rather than rounding it during cutover. */
    private function parseBalance(string $value): int
    {
        if (!preg_match('/\A([0-9]{1,12})(?:\.([0-9]{1,6}))?\z/', trim($value), $matches)) {
            throw new DomainException('Unsupported legacy gift wallet balance.');
        }

        return (int) $matches[1] * self::SCALE
            + (int) str_pad($matches[2] ?? '', 6, '0');
    }

    private function formatBalance(int $units): string
    {
        return intdiv($units, self::SCALE).'.'.str_pad((string) ($units % self::SCALE), 6, '0', STR_PAD_LEFT);
    }
}

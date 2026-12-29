<?php

namespace App\Services\Order;

use App\Enums\PaymentStatuses;
use App\Models\Order;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Payment\GiftWalletLedger;
use Illuminate\Support\Facades\DB;

/**
 * Returns a confirmed order's money to where it came from: the cash parts (gateway or wallet) to the
 * wallet, the gift part to the gift wallet. Call it inside a database transaction.
 */
class OrderRefundService
{
    /** Everything the buyer paid for this order. */
    public function refundable(Order $order): int
    {
        return (int) $order->payed + (int) $order->wallet_used + (int) $order->gift_withdraw;
    }

    /**
     * @param  int|null  $amount  null refunds the whole order
     * @return int  the order's share of the competition price (see Order::netAmount) that was released
     */
    public function refund(Order $order, string $description, ?int $amount = null): int
    {
        if ((int) $order->gift_withdraw > 0) {
            return DB::transaction(function () use ($order, $description, $amount) {
                $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
                if ((int) $locked->getRawOriginal('status') !== PaymentStatuses::CONFIRMED->value
                    || (int) $locked->gift_withdraw !== (int) $order->gift_withdraw
                    || (int) $locked->payed !== (int) $order->payed
                    || (int) $locked->wallet_used !== (int) $order->wallet_used) {
                    return 0;
                }
                $released = $this->refundLocked($locked, $description, $amount);
                $order->setRawAttributes($locked->getAttributes(), true);
                return $released;
            });
        }

        return $this->refundLocked($order, $description, $amount);
    }

    private function refundLocked(Order $order, string $description, ?int $amount): int
    {
        $total = $this->refundable($order);
        if ($total <= 0) {
            return 0;
        }

        $isFull   = is_null($amount) || $amount >= $total;
        $amount   = $isFull ? $total : max($amount, 0);
        $released = $isFull ? $order->netAmount() : (int) round($order->netAmount() * $amount / $total);

        $fromPayed  = min($amount, (int) $order->payed);
        $fromWallet = min($amount - $fromPayed, (int) $order->wallet_used);
        $fromGift   = $amount - $fromPayed - $fromWallet;

        // locked: a payment of the same user may be running
        $user = User::query()->lockForUpdate()->find($order->user_id);
        $cash = $fromPayed + $fromWallet;

        if ($cash > 0) {
            $user->wallet += $cash;
            $user->save();

            WalletTransaction::create([
                'data'                 => json_encode(['walletBalance' => $user->wallet]),
                'user_id'              => $user->id,
                'amount'               => $cash,
                'description'          => $description,
                'type'                 => WalletTransaction::CREDIT,
                'transactionable_id'   => $order->id,
                'transactionable_type' => morphName($order),
            ]);
        }

        if ($fromGift > 0) {
            $reference = 'order:'.$order->id;
            // Remaining gift amount identifies each legitimate partial refund.
            $key = $reference.':refund:'.(int) $order->gift_withdraw;
            app(GiftWalletLedger::class)->post($user, $fromGift, 'ticket_refund', $reference, $key);
        }

        if ($isFull) {
            $order->status = PaymentStatuses::REFUNDED->value;
        } else {
            // keep the order confirmed for the slots that stay; reduce what is still refundable
            $order->payed         = (int) $order->payed - $fromPayed;
            $order->wallet_used   = (int) $order->wallet_used - $fromWallet;
            $order->gift_withdraw = (int) $order->gift_withdraw - $fromGift;
        }
        $order->save();

        return $released;
    }
}

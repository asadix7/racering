<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\User;
use App\Enums\PaymentStatuses;
use App\Services\Payment\GiftWalletLedger;
use Illuminate\Support\Facades\DB;
use App\Models\WalletTransaction;

/**
 * Gives back the wallet and gift money a combined (wallet + gateway) payment took up front,
 * when the payment did not complete. Safe to call more than once for the same order.
 */
class OrderWalletRefund
{
    public const DESCRIPTION = 'برگشت مبلغ کیف پول (پرداخت ترکیبی ناموفق)';

    public function refund(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if (!in_array((int) $locked->getRawOriginal('status'), [PaymentStatuses::FAILED->value, PaymentStatuses::PENDING->value], true)) {
                return;
            }
            $this->refundLocked($locked);
            $order->setRawAttributes($locked->getAttributes(), true);
        });
    }

    private function refundLocked(Order $order): void
    {
        $walletUsed = (int) ($order->wallet_used ?? 0);
        $giftUsed   = (int) ($order->gift_withdraw ?? 0);
        if ($walletUsed <= 0 && $giftUsed <= 0) {
            return;
        }

        $user = User::query()->lockForUpdate()->findOrFail($order->user_id);

        // gift_withdraw is zeroed after the refund, so it can't be refunded twice
        if ($giftUsed > 0) {
            $reference = 'order:'.$order->id;
            app(GiftWalletLedger::class)->post($user, $giftUsed, 'failed_refund', $reference, $reference.':failed-refund');
            $order->gift_withdraw = 0;
            $order->save();
        }

        if ($walletUsed <= 0) {
            return;
        }

        $alreadyRefunded = WalletTransaction::where('transactionable_type', morphName($order))
            ->where('transactionable_id', $order->id)
            ->where('type', WalletTransaction::CREDIT)
            ->where('description', self::DESCRIPTION)
            ->exists();

        if ($alreadyRefunded) {
            return;
        }

        $user->wallet += $walletUsed;
        $user->save();

        WalletTransaction::create([
            'data'                 => json_encode(['walletBalance' => $user->wallet]),
            'user_id'              => $user->id,
            'amount'               => $walletUsed,
            'description'          => self::DESCRIPTION,
            'type'                 => WalletTransaction::CREDIT,
            'transactionable_id'   => $order->id,
            'transactionable_type' => morphName($order),
        ]);
    }
}

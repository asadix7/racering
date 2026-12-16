<?php

namespace App\Console\Commands;

use App\Enums\PaymentStatuses;
use App\Models\Order;
use App\Services\Order\OrderWalletRefund;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpirePendingOrders extends Command
{
    /** Same limit as Order::getStatusAttribute: an order can't be completed after 2 hours. */
    private const MAX_AGE_HOURS = 2;

    protected $signature   = 'orders:expire-pending';
    protected $description = 'Fail gateway orders nobody completed and give back the wallet money they took';

    public function handle(OrderWalletRefund $refunds): int
    {
        $count = 0;

        // raw status column: the model accessor would hide the difference between pending and failed
        Order::query()
            ->whereIn('status', [PaymentStatuses::PENDING->value, PaymentStatuses::FAILED->value])
            ->where('created_at', '<', now()->subHours(self::MAX_AGE_HOURS))
            ->where(fn ($query) => $query->where('wallet_used', '>', 0)->orWhere('gift_withdraw', '>', 0))
            ->chunkById(100, function ($orders) use ($refunds, &$count) {
                foreach ($orders as $order) {
                    DB::transaction(function () use ($order, $refunds, &$count) {
                        $locked = Order::query()->lockForUpdate()->find($order->id);
                        $status = (int) $locked->getRawOriginal('status');
                        if (!in_array($status, [PaymentStatuses::PENDING->value, PaymentStatuses::FAILED->value], true)) {
                            return; // paid in the meantime
                        }

                        $locked->forceFill(['status' => PaymentStatuses::FAILED->value])->save();
                        $refunds->refund($locked);
                        $count++;
                    });
                }
            });

        $this->info("expired orders: {$count}");

        return self::SUCCESS;
    }
}

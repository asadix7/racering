<?php

namespace App\Services\Payment;

use App\Enums\PaymentStatuses;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Order\OrderService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Payment\Facade\Payment;

/**
 * Combined payment: deduct what the user has in their wallet, send the rest to gateway.
 */
class CombinedPayment extends BasePaymentStrategy implements PaymentStrategy
{
    protected string $defaultDriver;

    public function __construct(OrderService $orderService)
    {
        parent::__construct($orderService);
        $this->defaultDriver = config('payment.default');
    }

    public function pay(Request $request, User $user): array|\Shetabit\Multipay\RedirectionForm
    {
        $totalAmount  = (int) $request->get('amount');
        $giftAmount   = $this->usableGiftAmount($request, $user, $totalAmount);
        $walletAmount = min((int) $user->wallet, $totalAmount - $giftAmount);
        $gatewayAmount = $totalAmount - $giftAmount - $walletAmount;

        if ($gatewayAmount <= 0) {
            throw new Exception('موجودی کیف پول برای این پرداخت کافی است، لطفاً گزینه پرداخت از کیف پول را انتخاب کنید.');
        }

        $gatewayAmountWithFee = $gatewayAmount + $this->orderService->set_site_earn_for_each_transaction($gatewayAmount);

        DB::beginTransaction();
        try {
            $orderable = $this->orderService->getOrderable($request);

            $request->merge(['wallet_used' => $walletAmount]);

            $orderData = $this->orderService->createOrderData($request, $orderable, $this->defaultDriver, $gatewayAmountWithFee);
            $orderData['status']      = PaymentStatuses::PENDING->value;
            $orderData['wallet_used'] = $walletAmount;
            $orderData['gift_withdraw'] = $giftAmount;

            $order = $this->orderService->createOrder($user, $orderData);

            // Deduct wallet immediately; refunded in CallbackController on failure
            if ($giftAmount > 0) {
                $user->updateGiftWallet($user->getGiftWallet() - $giftAmount);
            }

            if ($walletAmount > 0) {
                $user->wallet -= $walletAmount;
                $user->save();

                WalletTransaction::create([
                    'data'                 => json_encode(['walletBalance' => $user->wallet]),
                    'user_id'              => $user->id,
                    'amount'               => $walletAmount,
                    'description'          => 'کسر مبلغ از کیف پول برای پرداخت ترکیبی',
                    'type'                 => WalletTransaction::DEBIT,
                    'transactionable_id'   => $order->id,
                    'transactionable_type' => morphName($order),
                ]);
            }

            DB::commit();

            $invoice = new Invoice();
            $invoice->amount(priceCurrencyCorrection($gatewayAmountWithFee, $this->defaultDriver));

            return $this->execPayment($this->defaultDriver, $invoice, $order);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('debug')->error('CombinedPayment error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            throw $e;
        }
    }

    /**
     * Gift wallet share of a combined payment, under the same limits as WalletPayment
     * (30% of capacity can use the gift wallet, weekly cap per user).
     */
    private function usableGiftAmount(Request $request, User $user, int $totalAmount): int
    {
        $giftBalance = (int) $user->getGiftWallet();
        if ($giftBalance <= 0) {
            return 0;
        }

        $orderable = $this->orderService->getOrderable($request);
        if ($orderable->orders()->where('gift_withdraw', '!=', 0)->count() + 1 > (30 * $orderable->capacity / 100)) {
            return 0;
        }

        return max(0, min($giftBalance, $user->amountPayFromGiftWallet(), $totalAmount));
    }

    protected function execPayment($driver, Invoice $invoice, $order)
    {
        try {
            return Payment::via($driver)
                ->callbackUrl(route('gateway.callback', ['payment_id' => $order->payment_id]))
                ->purchase($invoice, function ($driver, $transactionId) use ($order) {
                    $order->transaction_id = $transactionId;
                    $order->save();
                })
                ->pay();
        } catch (PurchaseFailedException $e) {
            // Refund wallet and mark order failed
            $this->refundWallet($order);
            $order->transaction_result = $e->getMessage();
            $order->status = 0;
            $order->save();
            throw new Exception($e->getMessage());
        }
    }

    private function refundWallet($order): void
    {
        $user = $order->user();

        if ($order->gift_withdraw > 0) {
            $user->updateGiftWallet($user->getGiftWallet() + $order->gift_withdraw);
            $order->gift_withdraw = 0;
            $order->save();
        }

        if ($order->wallet_used <= 0) {
            return;
        }
        $user->wallet += $order->wallet_used;
        $user->save();

        WalletTransaction::create([
            'data'                 => json_encode(['walletBalance' => $user->wallet]),
            'user_id'              => $user->id,
            'amount'               => $order->wallet_used,
            'description'          => 'برگشت مبلغ کیف پول (پرداخت ترکیبی ناموفق)',
            'type'                 => WalletTransaction::CREDIT,
            'transactionable_id'   => $order->id,
            'transactionable_type' => morphName($order),
        ]);
    }
}

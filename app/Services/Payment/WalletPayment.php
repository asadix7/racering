<?php

namespace App\Services\Payment;

use App\Enums\PaymentStatuses;
use App\Models\Competition\Competition;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Order\OrderService;
use Exception;
use Illuminate\Http\Request;

class WalletPayment  extends BasePaymentStrategy implements PaymentStrategy
{

    public function __construct(OrderService $orderService)
    {
        parent::__construct($orderService);

    }


    public function pay(Request $request, User $user): array
    {

        return $this->processWalletPayment($request, $user);

    }

    private function processWalletPayment(Request $request, User $user)
    {

        $mustPaid =  $request->get('amount');

        $giftWalletBalance =  $user->getGiftWallet();

        if (!$this->hasWalletBalance($user, $mustPaid, $giftWalletBalance)) {
            throw new Exception('موجودی کیف پول کافی نیست.');
        }
        // برداشت از هدیه و کیف پول
        $withdrawFromGiftWallet = $user->usableGiftAmount($this->orderService->getOrderable($request), (int) $mustPaid);
        if ($withdrawFromGiftWallet > 0) {
            $mustPaid -= $withdrawFromGiftWallet;
        }

        // the gift share may not have applied, so the cash part must still be covered by the wallet
        if ($mustPaid > $user->wallet) {
            throw new Exception('موجودی کیف پول کافی نیست.');
        }

        return $this->finalizeWalletPayment($user, $request, $mustPaid,$withdrawFromGiftWallet);



    }

    private function hasWalletBalance(User $user, float $mustPaid, float $giftWalletBalance): bool
    {
        return $user->wallet  + $giftWalletBalance >= ( $mustPaid )
            && $user->amountPayFromGiftWallet() + $user->amountPayFromWallet()  >= ($mustPaid)
            ;
    }

    private function finalizeWalletPayment(User $user, Request $request, float|int $mustPaid ,$withdrawFromGiftWallet)
    {
        try {

            $orderable = $this->orderService->getOrderable($request);

            $orderData = $this->orderService->createOrderData($request, $orderable, 'wallet', $mustPaid );

            /** @var Competition $orderable */
            if(!$orderable->purchaseAction($user, @$orderData['invoice_details'])){
                throw new Exception($orderable->title . 'مشکلی در خرید محصول بوجود آمد');
            }




$orderData['transaction_result'] = [
    'نتیجه'                      => 'خرید از طریق کیف پول انجام شد',
    'موجودی کاربر (قبل از خرید)' => (int) $user->wallet,
    'مبلغ برداشتی از حساب'       => (int) $request->get('amount'),
    'مبلغ برداشتی از حساب گیفت ها '  => $withdrawFromGiftWallet,
];
            $orderData['gift_withdraw'] = $withdrawFromGiftWallet;
$orderData['status']  = PaymentStatuses::CONFIRMED->value;

            $order = $this->orderService->createOrder($user, $orderData);
            if ($withdrawFromGiftWallet > 0) {
                $reference = 'order:'.$order->id;
                app(GiftWalletLedger::class)->post($user, -(int) $withdrawFromGiftWallet, 'ticket_spend', $reference, $reference.':spend');
            }

            if ($mustPaid > 0) {
                $user->wallet -= $mustPaid;
                $user->save();
                WalletTransaction::create([
                    'data' => json_encode(["walletBalance"=>$user->wallet]),
                    'user_id' => $user->id,
                    'amount' => $mustPaid,
                    'description' => 'کسر مبلغ برای خرید بلیط مسابقه',
                    'type' => WalletTransaction::DEBIT,
                    'transactionable_id' => $order->id,
                    'transactionable_type' => morphName($order),
                ]);
            }

            $orderable->orders()->attach(['order_id' => $order->id]);

            if ($orderable instanceof Competition) {
                $orderable->completePurchase($order);
            }

            $this->orderService->handelOrderWithDiscount($order);

            $result['ok']        = true;
            $result['msg']       = 'پرداخت با موفقیت انجام شد';
            $result['details'][] = $orderable->title . ' خریداری شد';
            $result['action'] = route('dashboard.payments');

            return $result;

        }
        catch (Exception $e) {
    throw new Exception($e->getMessage());
}


    }
}
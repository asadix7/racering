<?php

namespace App\Services;

use App\Enums\PaymentStatuses;
use App\Http\Controllers\Frontend\CallbackController;
use App\Models\Competition\Competition;
use App\Models\Options;
use App\Models\Plan;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Rules\api\itsFirstOrder;
use Exception;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Payment\Facade\Payment;

class OrderService
{

    const INCREASE_WALLET = 0;
    const BUY_COMPETITION_TICKET = 1;
    const ACTIVE_PRO_ACCOUNT = 2;
    protected  $mustPayed;

    public function __construct( protected DiscountService $discountService )  {
    }

    public function processOrder(Request $request, User $user)
    {

        // اعتبارسنجی درخواست
        $this->validateRequest($request, $user);

        $payFor =  $this->handePayFor($request->get('orderable_type'));

        $this->manageDiscountAmount($request, $user, $payFor);

        return  $this->dispatcherMethod($payFor,$request,$user);

    }
    private function dispatcherMethod(int $payFor,  Request $request, User $user)
    {
        switch ($payFor) {
            case self::INCREASE_WALLET:
                return  $this->increaseWallet($request, $user);
            case self::BUY_COMPETITION_TICKET:
                return  $this->buyCompetitionTicket($request, $user);
            case  self::ACTIVE_PRO_ACCOUNT:
                return  $this->activeProAccount($request, $user);
        }
    }
    private function validateRequest(Request $request, User $user)
    {
        $rules = [
            'amount' => ['required', 'integer', 'min:0', 'max:50000000'],
            'orderable_type' => ['required_with:orderable_id', 'string', 'in:Competitions,User'],
            'orderable_id' => ['required_with:orderable_type', 'integer', new itsFirstOrder($user->id, $request->get('orderable_type'))],
            'wallet' => ['nullable', 'boolean'],
            'coupon' => ['nullable', 'string'],
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            throw new \Exception($validator->messages()->first());
        }
    }

    public function handePayFor( $orderAbleType)
    {

         switch ($orderAbleType) {
             case is_null($orderAbleType):
             case null:
             case "wallet":
               return  self::INCREASE_WALLET;
             case "Competitions":
                return self::BUY_COMPETITION_TICKET;
             case "User":
                 return self::ACTIVE_PRO_ACCOUNT;
         }
    }

    private function manageDiscountAmount(Request $request, User $user, int $payFor)
    {

        [ $offValue , $discountType , $discountId] =  $this->discountService->getDiscountData($request, $user , $payFor );

        $amount    = isset($request->tariffId) ? (int) Plan::find($request->tariffId)->amount : (int) $request->get('amount');

        $mustPay = $amount - $offValue ;

        $request->merge([
            "amount" => $mustPay,
            "discountType" => $discountType,
            "discountId" => $discountId,
            "offValue" => $offValue,
            "real_amount" => $mustPay + $offValue,
        ]);

        return $mustPay;
    }
    private function increaseWallet(Request $request, User $user)
    {
        return $this->processGatewayPayment($request, $user);
    }

    private function activeProAccount(Request $request, User $user)
    {
        return $this->processGatewayPayment($request, $user);
    }

    private function buyCompetitionTicket(Request $request, User $user)
    {
        $mustPaid =  $request->get('amount');
        // اگر از کیف پول استفاده شود
        if ($this->isWalletPayment($request)) {
            return $this->processWalletPayment($request, $user);
        }
        // درگاه پرداخت
        return $this->processGatewayPayment($request, $user);
    }

    private function isWalletPayment(Request $request)
    {
        return (bool)$request->get('wallet');
    }

    /**
    For Buy Ticket * پردازش پرداخت از طریق کیف پول
     */
    private function processWalletPayment(Request $request, User $user)
    {
        $orderable = $this->getOrderable($request);
        $mustPaid =  $request->get('amount');

        $giftWalletBalance =  $user->getGiftWallet();

        if ($user->wallet <  ( $mustPaid - $giftWalletBalance) ) {
            throw new Exception('موجودی کیف پول کافی نیست.');
        }

        $withdrawFromGiftWallet = 0 ;

        // ابتدا از موجودی هدیه کم می‌کنیم
        if ($giftWalletBalance > 0) {
            if ($mustPaid <= $giftWalletBalance) {
                // اگر موجودی هدیه کافی بود، تمام مبلغ از هدیه کسر می‌شود
                $giftWalletBalance -= $mustPaid;
                $withdrawFromGiftWallet = $mustPaid;
                $mustPaid = 0; // تمام مبلغ پرداخت شده است
            }
            else {
                // اگر موجودی هدیه کافی نبود، تا جایی که می‌توانیم از هدیه کم می‌کنیم
                $mustPaid -= $giftWalletBalance;
                $withdrawFromGiftWallet = $mustPaid;
                $giftWalletBalance = 0; // موجودی هدیه به اتمام رسید
            }
            // به‌روزرسانی موجودی هدیه
            $user->updateGiftWallet($giftWalletBalance);
        }

        $orderData = $this->createOrderData($request, $orderable, 'wallet', $mustPaid );

        try {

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
            $orderData['status']  = PaymentStatuses::CONFIRMED->value;

            $order = $this->createOrder($user, $orderData);


            if ($mustPaid > 0) {

                $user->wallet -= $mustPaid;
                $user->save();

                WalletTransaction::create([
                    'user_id' => $user->id,
                    'amount' => $mustPaid,
                    'description' => 'کسر مبلغ برای خرید بلیط مسابقه',
                    'type' => WalletTransaction::DEBIT,
                    'transactionable_id' => $order->id,
                    'transactionable_type' => morphName($order),
                ]);
            }


            $orderable->orders()->attach(['order_id' => $order->id]);


            $this->handelOrderWithDiscount($request);




            $result['ok']        = true;
            $result['msg']       = 'پرداخت با موفقیت انجام شد';
            $result['details'][] = $orderable->title . ' خریداری شد';

        }
        catch (Exception $e) {
            throw new Exception($e->getMessage());
        }

        return $result;

    }


    private function usedDiscount(Request $request)
    {
        return   (int) $request->get('discountId') > 0;
    }



    /**
     * پردازش پرداخت از طریق درگاه پرداخت
     */
    private function processGatewayPayment(Request $request, User $user)
    {
        $orderable = $this->getOrderable($request);
        $mustPaid =  $request->get('amount');
        $mustPaid +=  $this->set_site_earn_for_each_transaction($mustPaid);
        $driver = config('payment.default');
        $invoice = new Invoice();
        $invoice->amount(priceCurrencyCorrection($mustPaid, $driver));
        $orderData = $this->createOrderData($request, $orderable, $driver,$mustPaid);
        $order = $this->createOrder($user, $orderData);

        if($mustPaid <=0){
            return   $this->completeOrderGatewayPayment($order,$request );
        }

        return $this->execPayment($driver, $invoice, $order) ;
    }

    /**
     * دریافت محصولی که کاربر قصد خرید آن را دارد
     */
    private function getOrderable(Request $request)
    {

        if(!$request->get('orderable_type')){
            return  null;
        }
        
        $morphMap = Relation::getMorphedModel($request->get('orderable_type'));
        $model = new $morphMap();
        return $model->findOrFail($request->get('orderable_id'));
    }

    /**
     * ایجاد داده‌های مربوط به سفارش
     */
    private function createOrderData(Request $request, $orderable, $driver ,$mustPaid )
    {

        $orderData = [
            'payed_for' => is_null($orderable) ? null : morphName($orderable),
            'payed_for_id' => $orderable->id ?? null,
            'driver' => $driver,
            'discount_type' => $request->get("discountType"),
            'discount' => $request->get("discountId"),
            'status' => PaymentStatuses::PENDING->value,
            'payment_id' => md5(uniqid()),
            'payed' => $mustPaid,
            'real_amount' => $request->get("real_amount"),
            'isPro' => isset($request->tariffId) && isset($request->isPro),
        ];
        if ($request->filled('data')) {
            $orderData['invoice_details'] = $request->get('data');
        }

        return $orderData;
    }

    private function set_site_earn_for_each_transaction($mustPaid)
    {
        $feePercentage = Options::firstWhere('key', 'feePercentage')->value;

        return   ($mustPaid * $feePercentage / 100);
    }

    public function rePayOrder($order_id, User $user)
    {
        $order = $user->orders()->firstWhere(['id' => $order_id, 'status' => '1']);
        if (is_null($order)) {
            throw new \Exception('سفارش مورد نظر یافت نشد.');
        }

        // دریافت مشخصات درگاه
        $driver = config('payment.default');
        $invoice = new Invoice();
        $invoice->amount(priceCurrencyCorrection($order->payed, $driver));

        return $this->execPayment($driver, $invoice, $order);


    }

    protected function execPayment($driver, $invoice, $order)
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
            $order->transaction_result = $e->getMessage();
            $order->status = 0;
            $order->save();
            throw new \Exception($e->getMessage());
        }
    }

    private function completeOrderGatewayPayment( $order, Request $request)
    {
        try {
            DB::beginTransaction();

                $discountCode = $this->processHaveDiscount($request);

                /** @var CallbackController $invoice */
                $invoice = app()->make(CallbackController::class);

                $result  = $invoice->Do_action_after_payed($order, "پرداخت با کد تخفیف " . $discountCode, $request);

                $result['action'] = route('dashboard.payments');

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();

            throw  $e;

        } finally {
            return  $result;
        }



    }

    public function changeOrderStatusToConfirm($order,$receipt, $request)
    {

        $order->transaction_result = [
            'receipt'  => $receipt,
            'response' => $request->all(),
        ];
        $order->status = PaymentStatuses::CONFIRMED->value;
        $order->save();


    }

    private function handelOrderWithDiscount(Request $request)
    {

        if($this->usedDiscount($request)){
            $this->discountService->changeDiscountCodeStatusToUsed($request->get("discountType"), $request->get("discountId"));
        }
    }

    public function createOrder(User $user, array $orderData)
    {
        return   $user->orders()->create($orderData);
    }

    private function processHaveDiscount(Request $request)
    {
        $disCountCode = "";
        $off_code = Session::get('off_code');

        if($this->usedDiscount($request)){
            $disCountCode =  $request->get("coupon");
        }elseif($off_code){
            $disCountCode = $off_code['name'];
            Session::remove('off_code');
        }
        return  $disCountCode;


    }


}

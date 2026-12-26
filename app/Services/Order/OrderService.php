<?php

namespace App\Services\Order;

use App\Enums\PaymentStatuses;
use App\Http\Controllers\Frontend\CallbackController;
use App\Models\Competition\Competition;
use App\Models\Options;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Competition\TicketPurchaseGuard;
use App\Rules\api\itsFirstOrder;
use App\Services\DiscountService;
use App\Services\Payment\GatewayPayment;
use App\Services\Payment\PaymentService;
use App\Services\Payment\PaymentStrategy;
use App\Services\Payment\WalletPayment;
use Exception;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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

    public function __construct(
        protected DiscountService $discountService ,
        protected OrderValidator $orderValidator ,
    )  {
    }


    public function processOrder(Request $request, User $user)
    {


        DB::beginTransaction();

        try {
                // The team-entry marker is reserved for the dedicated server-owned gateway intent.
                if (is_string($request->get('data')) && str_starts_with($request->get('data'), \App\Services\Competition\TeamCompetitionGateway::PREFIX)) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['payment' => 'مسیر پرداخت معتبر نیست.']);
                }
                // never trust the client for what was already taken from the wallet: a failed
                // payment refunds this value
                $request->merge(['wallet_used' => 0]);

                // serialize one user's payments so the wallet balance can't be spent twice
                $user = User::query()->lockForUpdate()->findOrFail($user->id);

                // price and eligibility of a ticket are decided here, not by the client
                if ($request->get('orderable_type') === 'Competitions') {
                    $request->request->remove('tariffId');
                    $request->query->remove('tariffId');
                    $request->json()->remove('tariffId');
                    $competition = Competition::query()->findOrFail((int) $request->get('orderable_id'));
                    app(TicketPurchaseGuard::class)->prepare($request, $competition, $user);
                }

                $this->orderValidator->validateRequest($request, $user);

                $amount = isset($request->tariffId) ? Plan::find($request->tariffId)->amount : $request->get('amount');
                $request->merge([  'amount' => (int)$amount,  ]);


                $payFor = $this->handePayFor($request->get('orderable_type'));
                $this->discountService->applyDiscount($request, $user , $payFor);
                $handler = OrderHandlerFactory::createHandler($payFor);
                $result =  $handler->handle($request, $user);

            DB::commit();

            return  $result ;

        }
        catch (\Exception $e) {
            DB::rollBack();

            Log::channel('debug')->error('Error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            throw  $e;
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

    public function isWalletPayment(Request $request)
    {
        return (bool)$request->get('wallet');
    }

    public function getOrderable(Request $request)
    {
        if(!$request->get('orderable_type')){
            return  null;
        }
        return  OrderableFactory::create($request->get('orderable_type'), $request->get('orderable_id'));

    }
    /**
     * ایجاد داده‌های مربوط به سفارش
     */
    public function createOrderData(Request $request, $orderable, $driver ,$mustPaid )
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
            'wallet_used' => (int) $request->get("wallet_used", 0),
        ];
        if ($request->filled('data')) {
            $orderData['invoice_details'] = $request->get('data');
        }

        return $orderData;
    }
    public function createOrder(User $user, array $orderData)
    {
        return   $user->orders()->create($orderData);
    }


    public function set_site_earn_for_each_transaction($mustPaid)
    {
        $feePercentage = Options::firstWhere('key', 'feePercentage')->value;

        return   ($mustPaid * $feePercentage / 100);
    }


    public function get_site_earn_from_transaction($paid)
    {
        $feePercentage = Options::firstWhere('key', 'feePercentage')->value;

        $originalAmount = $paid / (1 + ($feePercentage / 100));

        $commission = $paid - $originalAmount;

        return $commission;
    }




    public function processHaveDiscount(Request $request)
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
    public function handelOrderWithDiscount(Order $order)
    {
        if($order->discount > 0 ){
            $this->discountService->changeDiscountCodeStatusToUsed($order->discount_type, $order->discount);
        }
    }
    public function getOrderDiscount(Order $order) : array
    {
        if($order->discount > 0 ){
            $row =  $this->discountService->getDiscountData($order->discount_type, $order->discount);
           if(!empty($row)){
               return  $row;
           }
        }

        return [0,"-"] ;
    }



    private function usedDiscount(Request $request)
    {
        return   (int) $request->get('discountId') > 0;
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









}

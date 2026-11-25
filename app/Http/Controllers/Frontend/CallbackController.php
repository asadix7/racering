<?php

namespace App\Http\Controllers\Frontend;

use App\Enums\PaymentStatuses;
use App\Http\Controllers\api\WalletController;
use App\Http\Controllers\Dashboard\CompetitionController;
use App\Http\Controllers\Controller;
use App\Models\Competition\Competition;
use App\Models\Options;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\CompetitionService;
use App\Services\DiscountService;
use App\Services\IncomeService;
use App\Services\Order\OrderService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Payment\Facade\Payment;

class CallbackController extends Controller
{

    public function __construct(
        protected DiscountService $discountService,
        protected OrderService $orderService,
        protected IncomeService $incomeService
    )
    {

    }

    public $target_order;


    public function index($payment_id, Request $request)
    {

        $order  = Order::firstWhere(['payment_id' => $payment_id]);

        $result =  $this->isValidOrder($order);
        if( isset($result["ok"]) and $result["ok"]==false){
            // Safety net: if order failed and wallet was deducted but not refunded, refund now
            if ($order && $order->status == \App\Enums\PaymentStatuses::FAILED->value) {
                $this->refundWalletUsed($order);
            }
            return view('frontend.dashboard.callback', [
                'user'   => Auth::user(),
                'result' => $result,
            ]);
        }

        $this->target_order = $order;
        $user = $order->user();

        try {

            $receipt                = $this->check_Payment($order);
            $result                 = $this->Do_action_after_payed($order, $receipt, $request);
            $result['reference_id'] = $receipt->getReferenceId();
            $result['order'] = $order;

        } catch (InvalidPaymentException $e) {
            $result = $this->handel_catch_error($e);
        } catch (\Exception $e) {
            $order->status = 0;
            $order->save();
            $this->refundWalletUsed($order);
            $result = ['ok' => false, 'msg' => 'مشکلی در پردازش پرداخت پیش آمد'];
        }

        return view('frontend.dashboard.callback', [
            'user'   => $user,
            'result' => $result,
        ]);
    }

    private function check_Payment($order)
    {
        // بررسی صحت پرداخت
        return Payment::via($order->driver)
             ->amount(priceCurrencyCorrection($order->payed, $order->driver))
             ->transactionId($order->transaction_id)
             ->verify();
    }

    public function Do_action_after_payed($order, $receipt, $request)
    {
        $user = $order->user();

        try {

            $payed_for = $this->orderService->handePayFor($order->payed_for);

            $actionResult =  $this->dispatcherMethod($payed_for,$order);

            $this->orderService->changeOrderStatusToConfirm($order, $receipt, $request);

            $site_earn_from_transaction = $this->orderService->get_site_earn_from_transaction($order->payed);

            $this->incomeService->setIncomeFromTransaction($order, $site_earn_from_transaction);


            $this->orderService->handelOrderWithDiscount($order);

            // wallet charged from the "create competition" wizard: the payment is final, now create the competition
            $competitionResult = $payed_for === OrderService::INCREASE_WALLET ? $this->createPrepaidCompetition($order) : null;



            $result['payedForMessage'] =$actionResult["details"] ?? "" ;
            $result['ok']       = true;
            $result['msg'] = "پرداخت با موفقیت انجام شد";

            if ($competitionResult) {
                $result['competition'] = $competitionResult;
            }

            return $result;


        } catch (\Exception $e) {

            throw  $e;

        }

    }

    /**
     * Creates the competition whose form was kept by CompetitionController::prepayCompetition().
     * Never throws: the payment is already confirmed and the money is in the wallet either way.
     */
    private function createPrepaidCompetition($order): ?array
    {
        $details = $order->invoice_details;
        $prefix  = CompetitionController::PREPAY_ORDER_PREFIX;
        if (!is_string($details) || !str_starts_with($details, $prefix)) {
            return null;
        }

        $cacheKey = CompetitionController::PREPAY_CACHE_PREFIX . substr($details, strlen($prefix));
        $pending  = Cache::get($cacheKey);
        if (!$pending || (int) ($pending['user_id'] ?? 0) !== (int) $order->user_id) {
            return ['ok' => false, 'msg' => 'اطلاعات مسابقه یافت نشد؛ مبلغ پرداختی به کیف پول شما اضافه شد. لطفا مسابقه را دوباره ایجاد کنید.'];
        }
        Cache::forget($cacheKey); // one payment creates one competition

        try {
            $user        = $order->user(); // fresh copy, wallet already increased
            $competition = app(CompetitionService::class)->storeCompetition($pending['data'], $user);

            return ['ok' => true, 'url' => route('dashboard.competitions.edit', $competition->id), 'msg' => 'مسابقه با موفقیت ایجاد شد.'];
        } catch (\Throwable $e) {
            Log::channel('debug')->error('Prepaid competition creation failed: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return ['ok' => false, 'msg' => 'پرداخت انجام شد و مبلغ به کیف پول شما اضافه شد، اما ایجاد مسابقه با خطا روبرو شد: ' . $e->getMessage()];
        }
    }

    private function dispatcherMethod(int $payFor,$order)
    {
        $user = $order->user();

        switch ($payFor) {
           case OrderService::INCREASE_WALLET:
                 return  $this->increaseWallet($order, $user);
            case  OrderService::ACTIVE_PRO_ACCOUNT:
                return  $this->doProAction($order,$user);
             case OrderService::BUY_COMPETITION_TICKET:
                 return  $this->completeCompetitionBuyTicket($order, $user);
        }

    }






    private function doProAction($order, User $user)
    {
        $userProType = Plan::where('amount', $order->real_amount)->first();
        if (is_null($userProType)) {
            throw new \Exception('تعرفه مربوط به سفارش یافت نشد');
        }

        // one isPro row per user: extend a still-running subscription, otherwise start from now
        $meta  = $user->meta()->where('key', 'isPro')->latest('id')->first() ?? $user->meta()->make(['key' => 'isPro']);
        $start = Carbon::now();
        if ($meta->exists && $meta->value) {
            $current = Carbon::parse(json_decode($meta->value)->expired_at ?? null);
            if ($current->greaterThan($start)) {
                $start = $current;
            }
        }
        $expired_at = $start->copy()->addDays($userProType->days);

        $user->is_VIP = 1 ;
        $user->save();

        $this->incomeService->setIncomeFromVIPPromotion($order,$order->real_amount);

        $meta->value = json_encode(['isPro' => true, 'expired_at' => $expired_at->toDateTimeString()]);
        $meta->save();

        $PersianExpired_at = Pdate($expired_at);


        $result['details'] = "حساب شما تا تاریخ $PersianExpired_at  پرو شد ";
        return $result;

    }



    private function increaseWallet($order,$user)
    {

        $payed = $order->payed;
        $real_amount = $order->real_amount;

        if ($real_amount <= 0) {
            return false;
        }

        $CashBack =  $this->addCashBack($payed);
        $priceMustAdd =$real_amount + $CashBack ;
        $user->wallet += $priceMustAdd;
        $user->save();


        WalletTransaction::create([
            'data' => json_encode(["walletBalance"=>$user->wallet]),
            'user_id' => $user->id,
            'amount' => $priceMustAdd,
            'description' => '  افزایش کیف پول ',
            'type' => WalletTransaction::CREDIT, // افزودن به کیف پول
            'transactionable_id' => $order->id,
            'transactionable_type' => morphName($order),

        ]);


        $result['details'] = 'مبلغ ' . number_format($real_amount + $CashBack) . ' تومان به کیف پول شما اضافه شد';
        return $result;
    }

    private function addCashBack(int $payed)
    {
        if ($payed <= 0) {
            return 0;
        }
        // محاسبه Cashback
        $cashBack = Options::firstWhere('key', 'cashBack')->value;
        return   ($payed * $cashBack / 100);

    }



    public function completeCompetitionBuyTicket($order, $user)
    {
        $payed = $order->payed;
        $real_amount = $order->real_amount;

        try {
            $orderable = $this->findOrderable($order);

            if (!$orderable) {
                return $this->handleOrderableNotFound($payed, $user , $order);
            }
           // $this->isCorrectAmountPaid($orderable, $order, $user);

            $res =  $this->runProcessPurchase($orderable, $order, $user, $real_amount);

            return  $res;

        } catch (\Exception $e) {

            Log::channel('debug')->error('Error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);


            throw $e;

            // مدیریت خطاهای جدی
            // $this->handleCriticalError($e);
        }

    }
    /**
     * پردازش عملیات خرید محصول
     */
    private function runProcessPurchase($orderable,Order $order, $user, $mustPayed)
    {

        /** @var Competition $orderable */


        $real_amount = $order->real_amount;


        if ($orderable->purchaseAction($user, $order->invoice_details)) {

            $this->attachOrder($orderable, $order);

            $isMoreThanPricePayed = $real_amount - $mustPayed;

            $this->handleMoreThanPayed($isMoreThanPricePayed,$user);

            return ['details' => [$orderable->title . ' با موفقیت خریداری شد']];
        }

        return ['details' => ['مشکلی در خرید ' . $orderable->title . ' بوجود آمد']];
    }
    /**
     * پیدا کردن محصول موردنظر
     */
    private function findOrderable($order)
    {
        if (empty($order->payed_for) || empty($order->payed_for_id)) {
            return null;
        }

        $morphMap = Relation::getMorphedModel($order->payed_for);
        if (!$morphMap) {
            return null;
        }

        $model = new $morphMap();
        return $model->find($order->payed_for_id);
    }


    /*
     * محاسبه مبلغ نهایی مورد نیاز
     */
    private function calculateTotalPrice($orderable, $order)
    {
        $mustPayed = (int) $orderable->price($order->invoice_details);

        if (!is_null($order->discount)) {
            /** @var WalletController $payment */
            $payment = app()->make(WalletController::class);
            $payFor =  $this->handePayFor($request->get('orderable_type'));

            $mustPayed -= $order->discount;
        }

        return $mustPayed;
    }

    /**
     * مدیریت محصولی که پیدا نشد
     */
    private function handleOrderableNotFound($payed, $user ,$order)
    {
        $this->increaseWallet($payed, $user);

        if(!empty($order->payed_for_id)){
            return ['details' => ['محصول مورد نظر وجود نداشت (موجودی به کیف پول اضافه شد)']];
        }
        return ['details' => ['مبلغ به کیف پول اضافه شد']];
    }
    /**
     * مدیریت واریز کمتر از مبلغ محصول
     */
    private function handleInsufficientFunds($payed, $user)
    {
        $this->increaseWallet($payed, $user);
        return ['details' => ['مبلغ واریز شده کمتر از قیمت محصول است (مبلغ به کیف پول افزوده شد)']];
    }
    private function handleMoreThanPayed($isMoreThanPricePayed, $user)
    {
        if($isMoreThanPricePayed<=0){
            return  false;
        }

        $this->increaseWallet($isMoreThanPricePayed, $user);

        return ['details' => ['مبلغ واریز شده بیشتر  از قیمت محصول است (مبلغ اضافی به کیف پول افزوده شد)']];
    }

    /**
     * اتصال سفارش به محصول
     */
    private function attachOrder($orderable, $order)
    {
        $orderable->orders()->attach(['order_id' => $order->id]);
    }




    private function handel_catch_error(InvalidPaymentException $e)
    {
        $order        = $this->target_order;
        $result['ok'] = false;

        $order->status             = 0;
        $order->transaction_result = [
            'msg'  => $e->getMessage(),
            'code' => $e->getCode(),
        ];
        $order->save();

        $this->refundWalletUsed($order);

        $result['msg'] = $e->getCode() == 0 ? 'پرداخت ناموفق' : 'مشکلی در پرداخت پیش آمد';

        return $result;
    }

    private function refundWalletUsed($order): void
    {
        $walletUsed = (int) ($order->wallet_used ?? 0);
        $giftUsed   = (int) ($order->gift_withdraw ?? 0);
        if ($walletUsed <= 0 && $giftUsed <= 0) {
            return;
        }

        $user = $order->user();

        // gift_withdraw is zeroed after the refund, so it can't be refunded twice
        if ($giftUsed > 0) {
            $user->updateGiftWallet($user->getGiftWallet() + $giftUsed);
            $order->gift_withdraw = 0;
            $order->save();
        }

        if ($walletUsed <= 0) {
            return;
        }

        // Prevent double-refund: check no credit transaction already exists for this order
        $alreadyRefunded = WalletTransaction::where('transactionable_type', morphName($order))
            ->where('transactionable_id', $order->id)
            ->where('type', WalletTransaction::CREDIT)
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
            'description'          => 'برگشت مبلغ کیف پول (پرداخت ترکیبی ناموفق)',
            'type'                 => WalletTransaction::CREDIT,
            'transactionable_id'   => $order->id,
            'transactionable_type' => morphName($order),
        ]);
    }



    private function completeProductOrderOLD($order,$user)
    {
        // افزودن محصول برای کاربر
        $payed = $order->payed;

        try {

            if (!empty($order->payed_for) && !empty($order->payed_for_id)) {
                $morphMap  = Relation::getMorphedModel($order->payed_for);
                $model     = new $morphMap();
                $orderable = $model->find($order->payed_for_id);
                if (is_null($orderable)) {
                    $result['details'][] = 'محصول مورد نظر وجود نداشت (موجودی به کیف پول اضافه شد)';
                }
                else {
                    //احتساب مجدد مبلغ نیاز به پرداخت
                    $mustPayed = (int)$orderable->price($order->invoice_details);
                    if (!is_null($order->discount)) {
                        $mustPayed -= $order->discount;
                    }
                    if ($payed < $mustPayed) {
                        $result['details'][] = 'مبلغ واریز شده کمتر از قیمت محصول موردنظر است (مبلغ به کیف پول افزوده شد)';
                    }
                    else {
                        if ($orderable->purchaseAction($user, $order->invoice_details)) {
                            $payed -= $mustPayed;
                            $orderable->orders()->attach(['order_id' => $order->id]);
                            $result['details'][] = $orderable->title . ' با موفقیت خریداری شد';
                        }
                        else {
                            $result['details'][] = $orderable->title . 'مشکلی در خرید محصول بوجود آمد';
                        }
                    }
                }
            }
        }
        catch (\Exception $e) {
            //important err
        }

        // افزودن باقیمانده به کیف پول
        $this->increaseWallet($payed,$user);



    }

    private function isValidOrder($order)
    {
        $result = [];
        // بررسی کد تراکنش
        if (is_null($order)) {
            $result['ok']  = false;
            $result['msg'] = 'کد تراکنش اشتباه است';
            return $result ;
        }



        // بررسی وضعیت پرداخت
        if ($order->status != PaymentStatuses::PENDING->value) {
            $result['ok'] = false;
            if ($order->status == PaymentStatuses::FAILED->value) {
                $result['msg'] = 'سفارش شما لغو شده است';
            }
            elseif ($order->status == PaymentStatuses::CONFIRMED->value) {
                $result['msg'] = 'سفارش شما قبلا پرداخت شده است';
            }
            else {
                $result['msg'] = 'مشکلی در وضعیت سفارش شما رخ داده است';
            }
        }

        return  $result;
    }



    private function isCorrectAmountPaid($orderable, $order , $user)
    {
        $payed = $order->payed;
        $real_amount = $order->real_amount;

        $mustPayed = $this->calculateTotalPrice($orderable, $order);
        if ($real_amount < $mustPayed) {
            return $this->handleInsufficientFunds($payed, $user);
        }

    }


}

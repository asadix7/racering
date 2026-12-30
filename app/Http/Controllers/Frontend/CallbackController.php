<?php

namespace App\Http\Controllers\Frontend;

use App\Enums\CompetitionStatus;
use App\Enums\PaymentStatuses;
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

        $receipt = null;

        try {

            $receipt = $this->check_Payment($order);

            $result = DB::transaction(function () use ($order, $receipt, $request) {
                // a repeated callback waits here and then finds the order already processed
                $locked = Order::query()->lockForUpdate()->find($order->id);
                if ((int) $locked->getRawOriginal('status') !== PaymentStatuses::PENDING->value) {
                    // A gift-bearing combined order may expire while the bank is
                    // verifying it. The verified gateway payment must not be lost.
                    if ((int) $order->getRawOriginal('gift_withdraw') > 0
                        && (int) $locked->getRawOriginal('status') === PaymentStatuses::FAILED->value) {
                        $this->refundWalletUsed($locked);
                        $this->creditVerifiedGiftOrderOnce($locked);

                        return ['ok' => false, 'msg' => 'خرید انجام نشد و مبلغ پرداختی به کیف پول شما اضافه شد'];
                    }

                    return ['ok' => false, 'msg' => 'سفارش شما قبلا پردازش شده است'];
                }
                $this->target_order = $locked;

                return $this->Do_action_after_payed($locked, $receipt, $request);
            });
            $result['reference_id'] = $receipt->getReferenceId();
            $result['order'] = $order->refresh();

        } catch (InvalidPaymentException $e) {
            $this->target_order = $order;
            $result = $this->handel_catch_error($e);
        } catch (\Exception $e) {
            Log::channel('debug')->error('Payment callback failed: ' . $e->getMessage(), ['order' => $order->id]);
            if ((int) $order->getRawOriginal('gift_withdraw') > 0) {
                $result = $this->failGiftOrderUnderLock($order, $receipt !== null);
            } else {
                $order->refresh();
                $order->status = 0;
                $order->save();
                $this->refundWalletUsed($order);
                $result = ['ok' => false, 'msg' => 'مشکلی در پردازش پرداخت پیش آمد'];

                // the bank already confirmed the money, so it must not be lost
                if ($receipt && (int) $order->payed > 0) {
                    $this->creditFailedPurchase($order);
                    $result['msg'] = 'خرید انجام نشد و مبلغ پرداختی به کیف پول شما اضافه شد';
                }
            }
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
        $orderable = $this->findOrderable($order);

        if (!$orderable) {
            throw new \Exception('محصول مورد نظر وجود نداشت');
        }

        return $this->runProcessPurchase($orderable, $order, $user);
    }

    /**
     * پردازش عملیات خرید محصول
     */
    private function runProcessPurchase($orderable, Order $order, $user)
    {
        /** @var Competition $orderable */

        // the competition may have been canceled or started while the user was at the bank
        if ((int) $orderable->status !== CompetitionStatus::SIGNING_UP) {
            throw new \Exception('ثبت‌نام این مسابقه فعال نیست.');
        }

        if (!$orderable->purchaseAction($user, $order->invoice_details)) {
            throw new \Exception('مشکلی در خرید ' . $orderable->title . ' بوجود آمد');
        }

        $this->attachOrder($orderable, $order);
        $orderable->completePurchase($order);

        return ['details' => [$orderable->title . ' با موفقیت خریداری شد']];
    }

    /** Puts the gateway part of an order whose purchase failed into the buyer's wallet. */
    private function creditFailedPurchase(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $user = User::query()->lockForUpdate()->find($order->user_id);
            $amount = (int) $order->payed;

            $user->wallet += $amount;
            $user->save();

            WalletTransaction::create([
                'data'                 => json_encode(['walletBalance' => $user->wallet]),
                'user_id'              => $user->id,
                'amount'               => $amount,
                'description'          => 'واریز مبلغ پرداختی به کیف پول (خرید ناموفق)',
                'type'                 => WalletTransaction::CREDIT,
                'transactionable_id'   => $order->id,
                'transactionable_type' => morphName($order),
            ]);
        });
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
        if ((int) $order->getRawOriginal('gift_withdraw') > 0) {
            return $this->failGiftOrderUnderLock($order, false, $e);
        }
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

    /** Preserve terminal order state when verification and expiry overlap. */
    private function failGiftOrderUnderLock(Order $order, bool $verified, ?InvalidPaymentException $failure = null): array
    {
        return DB::transaction(function () use ($order, $verified, $failure) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $status = (int) $locked->getRawOriginal('status');
            if (!in_array($status, [PaymentStatuses::PENDING->value, PaymentStatuses::FAILED->value], true)) {
                return ['ok' => false, 'msg' => 'سفارش شما قبلا پردازش شده است'];
            }

            if ($status === PaymentStatuses::PENDING->value) {
                $locked->status = PaymentStatuses::FAILED->value;
                if ($failure) {
                    $locked->transaction_result = ['msg' => $failure->getMessage(), 'code' => $failure->getCode()];
                }
                $locked->save();
            }
            $this->refundWalletUsed($locked);

            if ($verified && (int) $locked->payed > 0) {
                $this->creditVerifiedGiftOrderOnce($locked);
                return ['ok' => false, 'msg' => 'خرید انجام نشد و مبلغ پرداختی به کیف پول شما اضافه شد'];
            }

            return ['ok' => false, 'msg' => $failure && $failure->getCode() == 0 ? 'پرداخت ناموفق' : 'مشکلی در پردازش پرداخت پیش آمد'];
        });
    }

    /** Caller holds the order lock; retain the existing cash credit format. */
    private function creditVerifiedGiftOrderOnce(Order $order): void
    {
        if ((int) $order->payed <= 0) {
            return;
        }

        $credited = WalletTransaction::query()
            ->where('user_id', $order->user_id)
            ->where('transactionable_id', $order->id)
            ->where('transactionable_type', morphName($order))
            ->where('type', WalletTransaction::CREDIT)
            ->where('description', 'واریز مبلغ پرداختی به کیف پول (خرید ناموفق)')
            ->lockForUpdate()->first();

        if (!$credited) {
            $this->creditFailedPurchase($order);
        }
    }

    private function refundWalletUsed($order): void
    {
        app(\App\Services\Order\OrderWalletRefund::class)->refund($order);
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
}

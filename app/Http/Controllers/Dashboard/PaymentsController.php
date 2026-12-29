<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\FrozenAssetStatus;
use App\Enums\FrozenAssetTypes;
use App\Http\Controllers\Controller;
use App\Models\FrozenAssets;
use App\Models\Order;
use App\Models\SmsToken;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Notifications\Admin\WithdrawRequest;
use App\Rules\EmailOrPhone;
use App\Rules\isIdentified;
use App\Services\Order\OrderService;
use App\Services\OTPService;
use App\Services\Payment\PaymentService;
use App\Services\Payment\GiftWalletLedger;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PaymentsController extends Controller
{
    private const PAYMENTS_PER_PAGE = 10;
    //Get Authenticated User
    private User $user;
    public function __construct(
        protected  PaymentService $paymentService
    )
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $this->user = Auth::user();
            return $next($request);
        });
    }

    // My Payments
    public function myPayments()
    {
        return view('frontend.dashboard.financial-records', [
            'user' => $this->user,
        ]);
    }

    public function myWalletTransactions(Request $request)
    {
        return view('frontend.dashboard.wallet-financial-records', [
            'user' => $this->user,
        ]);
    }

    public function myCheckouts(Request $request)
    {
        return view('frontend.dashboard.checkout-financial-records', [
            'user' => $this->user,
        ]);
    }


    // My Payments Ajax
    public function ajaxMyPayments(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'ListType'   => ['nullable', 'integer', 'in:0,1,2,3'],
            'page'   => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'integer', 'in:0,1,2,3'],
            'period' => ['nullable', 'integer', 'min:1', 'max:365'],
            's'      => ['nullable', 'string', 'max:100'],
        ]);
        $result = [];
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
            return $result;
        }

        return $this->paymentService->showList($request, $this->user);


    }




    public function cancelWithdraws(Request $request){

        $sessionData   = $this->getOtpSessionData();

        if($sessionData && !empty($sessionData)){
            $create_for = $sessionData["create_for"];
            if($create_for == OTPService::request_for_withdraw){
                //TODO
            }
        }

        Session::forget(OTPService::OTP_TOKEN_SESSION_NAME);

        return Redirect::back()->with(['message' => 'با موفقیت انجام شد  ']);

    }

    public function withdrawGiftRequest(Request $request, OTPService $OTPService)
    {
        $request->validate([
            'requestAmount' => ['required', 'integer', 'min:1', new isIdentified()],
            'userInfo' => ['required'],
        ], [
            'requestAmount.min' => 'مبلغ هدیه باید بیشتر از صفر باشد',
        ]);

        $receiver = User::query()->select("phone","username","email","phone","displayName","id","created_at")
            ->where('username', $request->userInfo)
            //->orWhere('phone', $request->userInfo)
            ->first();

        if (!$receiver) {
            return Redirect::back()->withInput()->withErrors(['message' => 'کاربری با این اطلاعات یافت نشد.']);
        }
        if ($identified = $receiver->meta()->where(['key' => 'identified'])->first())
        {
            if ($identified->value!=1){
                return Redirect::back()->withInput()->withErrors(['message' => 'ارسال هدیه به کاربران احراز هویت نشده امکان‌پذیر نیست ']);

            }
        }
        if ($receiver->created_at->gt(Carbon::now()->subHours(48))) {
            return Redirect::back()->withInput()->withErrors(['message' => 'امکان ارسال هدیه به کاربرانی که کمتر از ۴۸ ساعت از عضویت آن‌ها گذشته وجود ندارد.']);

        }
        if (!$this->haveUserBalance($request->requestAmount)) {
            return Redirect::back()->withInput()->withErrors(['message' => 'مبلغ درخواستی بیشتر از موجودی کیف پول است.']);
        }
        $todayTransactions = WalletTransaction::where('description', 'کسر مبلغ   برای شارژ هدیه')
            ->where('user_id', $this->user->id)
            ->whereDate('created_at', Carbon::today());
        $todayTransactionsAmount = $todayTransactions->sum('amount') + $request->requestAmount;

        $last7DaysTransactions = WalletTransaction::where('description', 'کسر مبلغ   برای شارژ هدیه')
                ->where('user_id', $this->user->id)
                ->whereBetween('created_at', [Carbon::now()->subDays(7), Carbon::now()]);
        $last30DaysTransactions = WalletTransaction::where('description', 'کسر مبلغ   برای شارژ هدیه')
            ->where('user_id', $this->user->id)
            ->whereBetween('created_at', [Carbon::now()->subMonth(), Carbon::now()]);
        if ($last7DaysTransactions->where('transactionable_id',$receiver->id)->exists()){
            return Redirect::back()->withInput()->withErrors(['message' => 'به هر نفر در هفته فقط یک بار امکان ارسال هدیه وجود دارد']);

        }
        if ($todayTransactions->groupBy('transactionable_id')->get()->count() >=3){
            return Redirect::back()->withInput()->withErrors(['message' => 'سقف تعداد ارسال هدیه در روز ۳ نفر است.']);


        }
        if ($last7DaysTransactions->groupBy('transactionable_id')->get()->count() >= 10){
            return Redirect::back()->withInput()->withErrors(['message' => 'سقف تعداد ارسال هدیه در هفته ۱۰ نفر است.']);


        }
        if ($last30DaysTransactions->count() >=14){
            return Redirect::back()->withInput()->withErrors(['message' => 'سقف تعداد ارسال هدیه در ماه ۱۴ بار است.']);
        }
             $last7DaysTransactionsAmount = $last7DaysTransactions->sum('amount') + $request->requestAmount;
        if ($todayTransactionsAmount > 500000 or $last7DaysTransactionsAmount > 2000000){
            return Redirect::back()->withInput()->withErrors(['message' => 'سقف انتقال پول برای هر شخص روزانه ۵۰۰ هزار تومان و در هفته ۲ میلیون تومان می باشد']);

        }
        $receiver_item = $this->user->phone;
        //$receiver_item ="09374856772";
        $Otp_type = 0; //Send
        $res      = $OTPService->setReceiverAddress($receiver_item)
            ->setDeviceType(1)
            ->setToken(generateNDigitRandomNumber(4))
            ->set_for($OTPService::REQUEST_FOR_GIFT_WITHDRAW)
            ->setCallBackRouteName('dashboard.payments.check')
            ->set_otp_type($Otp_type)
            ->handel_OTP();

        if ($res) {
            $OTP                   = Session::get(OTPService::OTP_TOKEN_SESSION_NAME);
            $OTP['withdraw_value'] = $request->requestAmount;
            $OTP['receiver'] = $receiver;
            $OTP['gift_operation'] = (string) Str::uuid();
            Session::put(OTPService::OTP_TOKEN_SESSION_NAME, $OTP);
            return Redirect::back()->with(['message' => 'پیامک برای شما ارسال شد ']);
        }
        return Redirect::back()->withInput()->withErrors(['message' => 'خطا در ارسال پیامک.']);
    }





    public function withdrawRequest(Request $request, OTPService $OTPService)
    {


        $request->validate([
            'requestAmount' => ['required', 'integer', 'min:100000', new isIdentified()],
            'cardId'        => ['nullable', 'string'],
        ], [
            'requestAmount.min' => "مبلغ درخواستی نباید کمتر از صد هزار تومان باشد",
        ]);

        // payout goes only to one of the user's verified bank accounts, never to typed-in numbers
        $card = $this->user->cards()
            ->where('status', 1)
            ->when($request->filled('cardId'), fn ($q) => $q->where('id', $request->cardId))
            ->orderBy('created_at')
            ->first();
        if (!$card) {
            return Redirect::back()->withInput()->withErrors(['message' => 'شماره حساب تایید‌شده‌ای برای برداشت یافت نشد.']);
        }

        if (!$this->haveUserBalance($request->requestAmount)) {
            return Redirect::back()->withInput()->withErrors(['message' => 'مبلغ درخواستی بیشتر از موجودی کیف پول است.']);
        }
        if ($this->user->withdrawAmountOfTheDay() + $request->requestAmount > 50000000) {
            return Redirect::back()->withInput()->withErrors(['message' => 'سقف برداشت روزانه ۵۰ میلیون تومان است']);
        }

        $receiver_item = $this->user->phone;
        //$receiver_item ="09374856772";
        $Otp_type = 0; //Send
        $res      = $OTPService->setReceiverAddress($receiver_item)
            ->setDeviceType(1)
            ->setToken(generateNDigitRandomNumber(4))
            ->set_for($OTPService::request_for_withdraw)
            ->setCallBackRouteName('dashboard.payments.check')
            ->set_otp_type($Otp_type)
            ->handel_OTP();

        if ($res) {
            $OTP                   = Session::get(OTPService::OTP_TOKEN_SESSION_NAME);
            $OTP['withdraw_value'] = $request->requestAmount;
            $OTP['card_number']    = $card->account_number;
            Session::put(OTPService::OTP_TOKEN_SESSION_NAME, $OTP);
            return Redirect::back()->with(['message' => 'پیامک برای شما ارسال شد ']);
        }
        return Redirect::back()->withInput()->withErrors(['message' => 'خطا در ارسال پیامک.']);
    }




    public function checkotp(Request $request, SmsToken $Sms_Model)
    {
        $request->validate([
            'otp' => ['required', 'integer'],
        ], [
            'otp.required' => 'کد تایید اشتباه است',
            'otp.integer'  => 'کد تایید اشتباه است',
        ]);

        $sessionData   = $this->getOtpSessionData();

        $this->BasicValidationForWithdrawActions($request, $sessionData , $Sms_Model);

        $create_for = $sessionData["create_for"];
        $withdraw_value = $sessionData['withdraw_value'] ?? 0;

        switch ($create_for){
            case OTPService::request_for_withdraw:
                $this->invokeWithdrawRequest($withdraw_value, $sessionData['card_number'] ?? null);
            break;
            case OTPService::REQUEST_FOR_GIFT_WITHDRAW:
                $this->invokeGiftRequest($request, $sessionData);
            break;
        }

        Session::forget(OTPService::OTP_TOKEN_SESSION_NAME);

        return Redirect::back()->with(['message' => 'درخواست شما با موفقیت ثبت شد.']);
    }

    private function isCorrectToken($OtpToken, $session_data, SmsToken $Sms_Model)
    {
        $receiver_item = $session_data['user_phone'] ?? '';
        $active_token  = $session_data['token']      ?? '';

        $active_token_row = $Sms_Model->check_active_token($receiver_item);
        if (!$active_token_row) {
            Session::forget(OTPService::OTP_TOKEN_SESSION_NAME);
            return  false;
        }
        if ($active_token != $OtpToken) {
            return  false;
        }
        return  true;
    }

    private function invokeWithdrawRequest($withdraw_value, $cardNumber = null)
    {
        $frozen_assets = null;

        DB::transaction(function () use ($withdraw_value, $cardNumber, &$frozen_assets) {

            $frozen_assets = $this->user->frozenAssets()->create([
                'amount' => $withdraw_value,
                'status' => FrozenAssetStatus::PENDING,
                'type'   => FrozenAssetTypes::WITHDRAW_REQUEST,
            ]);

            // destination card picked in the wallet withdraw form
            if ($cardNumber) {
                $frozen_assets->meta()->create(['key' => 'card_number', 'value' => $cardNumber]);
            }

            $this->user->wallet -= (int)$withdraw_value;
            $this->user->save();
            WalletTransaction::create([
                'data' => json_encode(["walletBalance"=>$this->user->wallet]),
                'user_id' => $this->user->id,
                'amount' => $withdraw_value,
                'description' => 'کسر   برای بلاک کردن درخواست تسویه ',
                'type' => WalletTransaction::DEBIT,
                'transactionable_id' => $frozen_assets->id,
                'transactionable_type' => morphName($frozen_assets),
            ]);
        });


        // the request is already saved; a failing SMS (e.g. duplicate-request rejection) must not break it
        $admins = \App\Models\User::whereIn('id', array_column(getAdminUsers(), 'id'))->get();
        foreach ($admins as $admin) {
            $this->notifySafely($admin, new WithdrawRequest($frozen_assets, $this->user, 'Admin'));
        }
        $this->notifySafely($this->user, new WithdrawRequest($frozen_assets, $this->user, 'User'));

        return Redirect::back()->with(['message' => 'درخواست تسویه با موفقیت ارسال شد']);
    }

    private function notifySafely($notifiable, $notification)
    {
        try {
            Notification::send($notifiable, $notification);
        } catch (\Throwable $e) {
            Log::error('Withdraw notification failed: ' . $e->getMessage());
        }
    }

    private function haveUserBalance($requestAmount)
    {
        return $requestAmount <= $this->user->wallet;
    }

    private function getOtpSessionData()
    {
        $sessionData   = Session::get(OTPService::OTP_TOKEN_SESSION_NAME);
        if(!$sessionData ||  empty($sessionData)){
            Session::forget(OTPService::OTP_TOKEN_SESSION_NAME);
            // a redirect can't be returned as session data, so it is thrown to be sent as the response
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                Redirect::back()->withErrors(['message' => 'کد تایید منقضی شده است. لطفاً دوباره درخواست دهید.'])
            );
        }
        return $sessionData ;
    }

    private function BasicValidationForWithdrawActions(Request $request, array $sessionData , $Sms_Model)
    {

        // redirects can't be returned from here, so failures are raised as validation errors
        if (!$this->haveUserBalance($sessionData['withdraw_value'] ?? $request->requestAmount)) {
            throw ValidationException::withMessages(['message' => 'مبلغ درخواستی بیشتر از موجودی کیف پول است.']);
        }

        if (!$this->isCorrectToken($request->otp, $sessionData, $Sms_Model)) {
            throw ValidationException::withMessages(['otp' => 'کد تایید اشتباه است']);
        }


    }

    private function invokeGiftRequest(Request $request, array $sessionData)
    {
        $amount = (int) ($sessionData['withdraw_value'] ?? 0);
        $receiverId = (int) ($sessionData['receiver']->id ?? 0);
        $operation = $sessionData['gift_operation'] ?? null;
        if ($amount < 1 || !$receiverId || !is_string($operation) || !Str::isUuid($operation)) {
            throw ValidationException::withMessages(['message' => 'درخواست هدیه معتبر نیست؛ دوباره درخواست دهید.']);
        }

        DB::transaction(function () use ($amount, $receiverId, $operation, $sessionData) {
            // Use deterministic lock order for transfers in either direction.
            $users = User::query()->whereIn('id', [$this->user->id, $receiverId])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $sender = $users->get($this->user->id);
            $receiver = $users->get($receiverId);
            if (!$sender || !$receiver) {
                throw ValidationException::withMessages(['message' => 'کاربر یافت نشد.']);
            }

            $key = 'gift:'.$operation;
            $existing = DB::table('gift_wallet_transactions')->where('user_id', $receiverId)
                ->where('operation_key', $key)->lockForUpdate()->first();
            if ($existing) {
                if ((int) $existing->delta !== $amount || $existing->kind !== 'transfer_received'
                    || $existing->reference !== 'sender:'.$sender->id) {
                    throw ValidationException::withMessages(['message' => 'درخواست هدیه معتبر نیست.']);
                }
                return;
            }

            $token = SmsToken::query()->where('number', $sender->phone)->lockForUpdate()->first();
            if (!$token || (string) $token->code !== (string) ($sessionData['token'] ?? '')
                || Carbon::parse($token->exp_time)->lt(now())
                || Carbon::parse($sessionData['exp_time'])->lt(now())) {
                throw ValidationException::withMessages(['otp' => 'کد تایید اشتباه است']);
            }

            if ($sender->wallet < $amount) {
                throw ValidationException::withMessages(['message' => 'مبلغ درخواستی بیشتر از موجودی کیف پول است.']);
            }

            $receiverIdentified = $receiver->meta()->where('key', 'identified')->first();
            if (($receiverIdentified && $receiverIdentified->value != 1)
                || $receiver->created_at->gt(now()->subHours(48))) {
                throw ValidationException::withMessages(['message' => 'شرایط دریافت هدیه برقرار نیست.']);
            }

            // Recheck existing transfer limits under sender lock, without changing their values.
            $base = WalletTransaction::query()->where('user_id', $sender->id)
                ->where('description', 'کسر مبلغ   برای شارژ هدیه');
            $today = (clone $base)->whereDate('created_at', Carbon::today());
            $week = (clone $base)->whereBetween('created_at', [now()->subDays(7), now()]);
            $month = (clone $base)->whereBetween('created_at', [now()->subMonth(), now()]);
            if ((clone $week)->where('transactionable_id', $receiverId)->exists()
                || (clone $today)->distinct()->count('transactionable_id') >= 3
                || (clone $week)->distinct()->count('transactionable_id') >= 10
                || $month->count() >= 14
                || $today->sum('amount') + $amount > 500000
                || $week->sum('amount') + $amount > 2000000) {
                throw ValidationException::withMessages(['message' => 'سقف ارسال هدیه تکمیل شده است.']);
            }

            app(GiftWalletLedger::class)->post($receiver, $amount, 'transfer_received', 'sender:'.$sender->id, $key);
            $sender->wallet -= $amount;
            $sender->save();

            WalletTransaction::create([
                'data' => json_encode(['walletBalance' => $sender->wallet]),
                'user_id' => $sender->id,
                'amount' => $amount,
                'description' => 'کسر مبلغ   برای شارژ هدیه',
                'type' => WalletTransaction::DEBIT,
                'transactionable_id' => $receiver->id,
                'transactionable_type' => morphName($receiver),
            ]);

            // Consume only this gift challenge; keep the existing OTP rate-limit counter.
            $token->exp_time = now()->subSecond();
            $token->save();
        });
    }
}

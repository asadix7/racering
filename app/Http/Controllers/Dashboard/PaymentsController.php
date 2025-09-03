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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;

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
            'ListType'   => ['nullable', 'integer', 'in:0,1,2'],
            'page'   => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'integer', 'in:0,1,2,3'],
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
            'requestAmount' => ['required', 'integer', new isIdentified()],
            'userInfo' => ['required'],
            ],
        );

        $receiver = User::query()->select("phone","username","email","phone","displayName","id")
            ->where('username', $request->userInfo)
            //->orWhere('phone', $request->userInfo)
            ->first();

        if (!$receiver) {
            return Redirect::back()->withErrors(['message' => 'کاربری با این اطلاعات یافت نشد.']);
        }


        if (!$this->haveUserBalance($request->requestAmount)) {
            return Redirect::back()->withErrors(['message' => 'مبلغ درخواستی بیشتر از موجودی کیف پول است.']);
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
            Session::put(OTPService::OTP_TOKEN_SESSION_NAME, $OTP);
            return Redirect::back()->with(['message' => 'پیامک برای شما ارسال شد ']);
        }
        return Redirect::back()->withErrors(['message' => 'خطا در ارسال پیامک.']);
    }





    public function withdrawRequest(Request $request, OTPService $OTPService)
    {


        $request->validate([
            'requestAmount' => ['required', 'integer', 'min:100000', new isIdentified()],
        ], [
            'requestAmount.min' => "مبلغ درخواستی نباید کمتر از صد هزار تومان باشد",
        ]);

        if (!$this->haveUserBalance($request->requestAmount)) {
            return Redirect::back()->withErrors(['message' => 'مبلغ درخواستی بیشتر از موجودی کیف پول است.']);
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
            Session::put(OTPService::OTP_TOKEN_SESSION_NAME, $OTP);
            return Redirect::back()->with(['message' => 'پیامک برای شما ارسال شد ']);
        }
        return Redirect::back()->withErrors(['message' => 'خطا در ارسال پیامک.']);
    }




    public function checkotp(Request $request, SmsToken $Sms_Model)
    {
        $request->validate([
            'otp' => ['required', 'integer'],
        ]);

        $sessionData   = $this->getOtpSessionData();

        $this->BasicValidationForWithdrawActions($request, $sessionData , $Sms_Model);

        $create_for = $sessionData["create_for"];
        $withdraw_value = $sessionData['withdraw_value'] ?? 0;

        switch ($create_for){
            case OTPService::request_for_withdraw:
                $this->invokeWithdrawRequest($withdraw_value);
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

    private function invokeWithdrawRequest($withdraw_value)
    {
        $frozen_assets = null;

        DB::transaction(function () use ($withdraw_value, &$frozen_assets) {

            $frozen_assets = $this->user->frozenAssets()->create([
                'amount' => $withdraw_value,
                'status' => FrozenAssetStatus::PENDING,
                'type'   => FrozenAssetTypes::WITHDRAW_REQUEST,
            ]);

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


        Notification::send(\App\Models\User::whereIn('id', array_column(getAdminUsers(), 'id'))->get(), new WithdrawRequest($frozen_assets, $this->user,'Admin'));
        Notification::send($this->user, new WithdrawRequest($frozen_assets, $this->user,'User'));

        return Redirect::back()->with(['message' => 'درخواست تسویه با موفقیت ارسال شد']);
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
            return Redirect::back()->withErrors(['message' => 'توکن یافت نشد']);
        }
        return $sessionData ;
    }

    private function BasicValidationForWithdrawActions(Request $request, array $sessionData , $Sms_Model)
    {

        if (!$this->haveUserBalance($request->requestAmount)) {
            return Redirect::back()->withErrors(['message' => 'مبلغ درخواستی بیشتر از موجودی کیف پول است.']);
        }

        if (!$this->isCorrectToken($request->otp, $sessionData, $Sms_Model)) {
            return Redirect::back()->withErrors(['message' => 'توکن وارد شده صحیح نیست  ']);
        }


    }

    private function invokeGiftRequest(Request $request, array $sessionData)
    {
        $request->validate([
            'receiverID' => ['required', 'integer','exists:users,id'],
            'requestAmount' => ['required', 'integer'],
            ],
        );

        $withdraw_value = (int) $request->get("requestAmount");

        /** @var User $receiverUserModel */
        $receiverUserModel = User::query()->find($request->get("receiverID"));



        /** @var OrderService $orderService */
        $orderService = app()->make(OrderService::class);

        DB::transaction(function () use ($withdraw_value, $receiverUserModel, $orderService) {

            $giftWalletBalance =  $receiverUserModel->getGiftWallet();

            $receiverUserModel->updateGiftWallet( ($giftWalletBalance + $withdraw_value) );


            $this->user->wallet -= (int)$withdraw_value;
            $this->user->save();


            WalletTransaction::create([
                'data' => json_encode(["walletBalance"=>$this->user->wallet]),
                'user_id' => $this->user->id,
                'amount' => $withdraw_value,
                'description' => 'کسر مبلغ   برای شارژ هدیه',
                'type' => WalletTransaction::DEBIT,
                'transactionable_id' => $receiverUserModel->id,
                'transactionable_type' => morphName($receiverUserModel),
            ]);

        });





    }
}

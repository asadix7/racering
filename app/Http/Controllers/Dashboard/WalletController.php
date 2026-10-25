<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Discount;
use App\Models\FrozenAssets;
use App\Models\Meta;
use App\Models\Options;
use App\Models\WalletTransaction;
use App\Rules\ValidateAdminDiscounts;
use App\Services\OTPService;
use App\Services\Vip\DiscountCodeVIPService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Session;

class WalletController extends Controller
{
    //Get Authenticated User
    private $user;
    private OTPService $OTPService;

    public function __construct(OTPService $OTPService)
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $this->user = Auth::user();
            return $next($request);
        });
        $this->OTPService = $OTPService;
    }

    // My Wallet
    public function myWallet()
    {
        $cashBack = Options::firstWhere('key', 'cashBack')->value;


        $this->OTPService->check_session();



        if(Session::has('off_code')){
            $off_code = Session::get('off_code');
        }


        $sendGiftModalID = "exampleModal3";
        $sendGiftModalRoute = route('dashboard.payments.checkAddGift');

        if(Session::has(OTPService::OTP_TOKEN_SESSION_NAME)){
            $OTP_SESSION = Session::get(OTPService::OTP_TOKEN_SESSION_NAME);
            if($OTP_SESSION["create_for"] == OTPService::REQUEST_FOR_GIFT_WITHDRAW){
                $requestGiftWithdrawSessionData = $OTP_SESSION;
            }else
            {
                $withdrawRequestSessionData = $OTP_SESSION;
            }
            $minutesLeft =    $this->OTPService->getRemindTime();
            $sendGiftModalRoute = route('dashboard.payments.check.otp');

        }


        return view('frontend.dashboard.wallet', [
            'user'     => $this->user,
            'off_code'     => $off_code ?? [] ,
            'amount'     =>  $off_code['amount'] ?? 0 ,
            'shouldPay'     =>  $off_code['shouldPay'] ?? 0 ,
            'requestGiftWithdrawSessionData'     => $requestGiftWithdrawSessionData ?? [] ,
            'withdrawRequestSessionData'     => $withdrawRequestSessionData ?? [] ,
            'sendGiftModalRoute'     => $sendGiftModalRoute ?? [] ,
            'minutesLeft'     => $minutesLeft ?? 0 ,
            'cashBack' => $cashBack > 0 ? $cashBack : false,
            'giftWallet' => $this->user->getGiftWallet(),
            'savedCards' => $this->savedCardNumbers(),
            'totalDeposits' => WalletTransaction::where('user_id', $this->user->id)
                ->where('type', WalletTransaction::CREDIT)->sum('amount'),
            'totalWithdrawals' => WalletTransaction::where('user_id', $this->user->id)
                ->where('type', WalletTransaction::DEBIT)->sum('amount'),
        ]);
    }

    // Card numbers used in earlier withdraw requests, newest first (withdraw tab suggestions)
    private function savedCardNumbers()
    {
        return Meta::query()
            ->where('metable_type', morphName(FrozenAssets::class))
            ->where('key', 'card_number')
            ->whereIn('metable_id', $this->user->frozenAssets()->select('id'))
            ->latest('id')
            ->pluck('value')
            ->unique()
            ->take(5)
            ->values();
    }

    // Deposit Request
    public function depositRequest(Request $request)
    {
        //doing ...
    }

    // check Off
    public function checkoff(Request $request)
    {

        $amount = price_filter($request->get("amount",0));

        // کد تخفیف برگزارکننده مسابقه
        if ($request->filled('competition_id')) {
            try {
                $organizerCode = app(DiscountCodeVIPService::class)
                    ->getValueOfDiscount((string) $request->get('name'), (int) $request->get('competition_id'));
            } catch (\Exception $e) {
                return ['ok' => false, 'msg' => $e->getMessage()];
            }

            return ['ok' => true, 'msg' => "کدتخفیف اعمال شد", 'value' => $organizerCode->value];
        }


        $Discount = Discount::where('name', $request->get('name'))
            ->where('start_at', '<=', date('Y-m-d'))
            ->where('end_at', '>=', date('Y-m-d'))
            ->first();

        if (empty($Discount) || empty($amount)) {
            $result['ok']  = false;
            $result['msg'] = "کدتخفیف یافت نشد"; // نمایش پیام خطا
            return $result;
        }

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اولین خطا
            return $result;
        }



        $value = [
            'start_at' => $Discount->start_at,
            'end_at'   => $Discount->end_at,
            'name'     => $Discount->name,
            'id'       => $Discount->id,
            'value'    => $Discount->value,
            'amount'    => $amount,
            'shouldPay'    => $amount - $Discount->value,
        ];

        Session::put('off_code', $value);

        $result['ok']  = true;
        $result['msg'] = "کدتخفیف اعمال شد";
        return $result;
    }



    // Delete Off
    public function destroy()
    {
        Session::remove('off_code');

        return back()->with(['success' => 'کدتخفیف حذف شد']);
    }
}

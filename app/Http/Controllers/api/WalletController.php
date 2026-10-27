<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentRequest;
use App\Services\Order\OrderService;
use App\Services\Payment\GatewayPayment;
use App\Services\Payment\WalletPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Shetabit\Multipay\RedirectionForm;

class WalletController extends Controller
{
    protected $orderService;

    public function __construct( OrderService $orderService )
    {
        $this->orderService = $orderService;
    }

    public  function pay(Request $request)
    {
        if (!auth()->check()) {
            return ['ok' => false, 'msg' => 'ابتدا وارد حساب کاربری خود شوید'];
        }



        $user = auth()->user();
        try {

            $amount = price_filter($request->amount);
            $request->merge([  'amount' => (int)$amount,  ]);


            if( (empty($amount) && $request->get("coupon") && empty($request->get("isPro")))    ){
                $result['ok']   = false;
                $result['msg'] = "مبلغ نباید خالی باشد" ;
                return $result ;
            }





            // wallet top-up with a zero/negative amount would only spam the payments list
            if ($amount <= 0 && empty($request->get('orderable_type')) && empty($request->get('isPro'))) {
                return ['ok' => false, 'msg' => 'مبلغ شارژ باید بیشتر از صفر باشد'];
            }

            $result = $this->orderService->processOrder($request, $user);

            $msg="";


            if($result instanceof RedirectionForm){
                $msg = "در حال انتقال به درگاه";
              //  $result =  json_decode($result->toJson());
            }

            $OkStatus = is_array($result) ? ($result["ok"] ?? true)  : true ;

            return [
                'ok' => $OkStatus,
                'result' => $result,
                'msg' => is_array($result) ? ($result["msg"] ?? $msg)  : $msg
            ];

        } catch (\Exception $e) {
            $result['ok']       = false;
            $result['msg'] = "پرداخت با مشکل مواجه شد" . $e->getMessage();

            Log::channel('debug')->error('Error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return $result ;

        }

    }


    public function rePayAction($order_id)
    {
        if (!auth()->check()) {
            return ['ok' => false, 'msg' => 'ابتدا وارد حساب کاربری خود شوید'];
        }

        $user = auth()->user();

        try {
            $result = $this->orderService->rePayOrder($order_id, $user);
            return [
                'ok' => true,
                'result' => json_decode($result->toJson()),
            ];
        } catch (\Exception $e) {

            return [
                'ok' => false,
                'error' => $e->getMessage(),
            ];
        }
    }


    public function getBalance()
    {
        if (!\auth()->check()) {
            return ['ok' => false, 'msg' => 'ابتدا وارد حساب کاربری خود شوید'];
        }

        $user = auth()->user();
        return ['ok' => true, 'balance' => $user->wallet];
    }




}

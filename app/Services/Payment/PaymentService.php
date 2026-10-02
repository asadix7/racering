<?php

namespace App\Services\Payment;

use App\Models\FrozenAssets;
use App\Models\Order;
use App\Models\User;
use App\Services\Order\BuyCompetitionTicketHandler;
use App\Services\Order\OrderService;
use Dflydev\DotAccessData\Data;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    public const PAYMENTS_PER_PAGE = 10;

    public function __construct(
        protected OrderService $orderService
    )
    {
    }


    public function pay(PaymentStrategy $paymentStrategy, Request $request, User $user)
    {
        return $paymentStrategy->pay($request, $user);
    }

    public function getPaymentStrategy(Request $request): PaymentStrategy
    {
        if ($this->isWalletPayment($request)) {
            $user   = auth()->user();
            $amount = (int) $request->get('amount');
            if ($user && $user->wallet > 0 && $user->wallet < $amount) {
                return resolve(CombinedPayment::class);
            }
            return resolve(WalletPayment::class);
        }
        return resolve(GatewayPayment::class);
    }

    public function isWalletPayment(Request $request)
    {
        return (bool)$request->get('wallet');

    }

    public function showList(Request $request, User $user){

        return $this->getPayments($request, $user);
    }

    public function getPayments(Request $request, User $user)
    {
        $queryObject =  $this->manageFetchingModelObject($request, $user);


        $financials = $queryObject->orderBy('id', 'desc')->paginate(self::PAYMENTS_PER_PAGE);



        $result['payments'] = ($financials->map(function ($financial) {
            return $this->buildTransactionData($financial);
            })->filter()
            ->values()
            ->toArray());


        $result['countAll'] = $financials->total(); // تعداد کل رکوردها
        $result['currentPage'] = $financials->currentPage();
        $result['perPage'] = $financials->perPage();

        return $result;


        //TODO : can using lazy
        // ->lazy();
        /* $financials->each(function ($financial) use (&$result) {
             $data = $this->buildTransactionData($financial);
             if ($data !== null) {
                 $result['payments'][] = $data;
             }
         });*/

    }

    private function buildTransactionData($financial)
    {
        try {

            return new PaymentDTO($financial,$this->orderService);

        } catch (Exception $e) {

            // مدیریت خطاها در اینجا
            Log::channel('debug')->error('Error processing financialable: ' . $e->getMessage(), [
                'id'   => $financial->id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return null;
        }
    }

    private function getPaymentId($financialable)
    {
        // بررسی نوع financialable و بازگرداندن id مرتبط
        if ($financialable instanceof Order) {
            return $financialable->transaction_id();
        }

        if ($financialable instanceof FrozenAssets) {
            return $financialable->transactionID();
        }

        return '';
    }
    private function getPaginationData(Request $request)
    {
        $page = $request->get('page', 1); // اگر صفحه ارسال نشده بود، مقدار پیش‌فرض 1
        $perPage = self::PAYMENTS_PER_PAGE;
        $skip = ($page - 1) * $perPage;

        return compact('page', 'perPage', 'skip');
    }

    public function manageFetchingModelObject(Request $request, User $user)
    {
        $typeOfList = $request->get("ListType") ?? 0 ;
        switch ($typeOfList){
            case "1";
                   return $this->getWalletTransactionsQueryObject($request, $user);
            case "2";
                return $this->getFrozenAssetsTransactionsQueryObject($request, $user);

            default:
                return $this->getOrderTransactionsQueryObject($request, $user);
        }

    }

    public function getWalletTransactionsQueryObject(Request $request, User $user)
    {
       return $user->wallTransactions()
            ->where(function ($query) use($request){
                if ($request->filled('status')) {
                    $status =(int)$request->get('status');
                    if($status > 0 ){
                        $query->where('type', '=', ( $status-1));

                    }
                }
                if ($request->filled('s')) {
                    $search = $request->input('s');
                    $search = str_replace(['%', '_'], ['\%', '\_'], $search);
                    $query->where('description', 'LIKE', "%$search%")
                        ->orWhere('amount', 'LIKE', "%$search%")
                        ->orWhere('transactionable_id', 'LIKE', "%$search%");

                }
            });
       ;

    }

    public function getFrozenAssetsTransactionsQueryObject(Request $request, User $user)
    {
        return $user->FrozenAssets()
            ->with("meta")
            ->where('type', '=', 'withdraw_request')
            ->where(function ($query) use($request){
                if ($request->get('status') > 0) {
                    $status =(int)$request->get('status');
                    $status = $status==3  ? 0 : $status;
                    $query->where('status', '=', $status);
                }
            });
    }

    private function getOrderTransactionsQueryObject(Request $request, User $user)
    {
          return
              $user->orders()
                    ->where(function ($query) use($request){
                        if ($request->filled('status')) {
                            $status =(int)$request->get('status');

                            $query->where('status', '=', $status);
                        }
                });
    }


}
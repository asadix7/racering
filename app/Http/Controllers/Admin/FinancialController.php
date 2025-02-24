<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatuses;
use App\Http\Controllers\Controller;
use App\Models\FrozenAssets;
use App\Models\Order;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Traits\DateConverter;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

class FinancialController extends Controller
{

    use DateConverter ;

    public function index(Request $request)
    {

        [$user_id,$status,$from,$to] = $this->getFilteredParams($request);

        // مجموع سفارش‌های موفق
        [$orderSumsFiltered , $orderSumsAll ] = $this->getTotalSumByStatus($request);



        $orders = $this->getTableRows($request);


        $uniqueUserNames = User::whereIn('id', Order::select('user_id')->groupBy('user_id')->pluck('user_id'))
            ->select('id', 'username','fname','lname')
            ->get()
            ->map(function ($row) {
                return['id' => $row->id, "name" => $row->username];
            });


        return view('admin.financials.index',
            compact('orders', 'uniqueUserNames', 'orderSumsFiltered' , 'orderSumsAll'));
    }
    public function frozenAssets(Request $request)
    {

        [$user_id, $status, $from, $to, $lname, $type, $price] = $this->getFilteredParams($request);


        if(empty($user_id) and empty($type) and empty($lname) and empty($price) ){
            $orderSumsFiltered = [] ;
        }
        else{
              $orderSumsFiltered = FrozenAssets::query()->selectRaw('type, SUM(amount) as total')
                  ->when($user_id > 0 , function ($query) use ($user_id) {
                      return $query->where('user_id', $user_id);
                  })
                  ->when($price > 0 , function ($query) use ($price) {
                      return $query->where('amount', $price);
                  })
                  ->when(!empty($type) , function ($query) use ($type) {
                      return $query->where('type', $type);
                  })
                  ->when(!empty($lname) , function ($query) use ($lname) {
                      return $query->where('lname', 'LIKE', "%{$lname}%");
                  })
                  ->when($from && $to, function ($query) use ($from,$to) {
                      $fromDate = $this->convertToGregorianDate($from);
                      $toDate   = $this->convertToGregorianDate($to);
                      return $query->whereBetween('created_at', [$fromDate, $toDate]);
                  })
                ->groupBy('type')
                ->get();

        }

        $orderSumsAll = FrozenAssets::query()->selectRaw('type, SUM(amount) as total')
            ->groupBy('type')
            ->get();



        $frozenAssetsQuery = FrozenAssets::query()->with("user")->latest()
            ->when($user_id > 0 , function ($query) use ($user_id) {
                return $query->where('user_id', $user_id);
            })
            ->when($price > 0 , function ($query) use ($price) {
                return $query->where('amount', $price);
            })
            ->when(!empty($type) , function ($query) use ($type) {
                return $query->where('type', $type);
            })
            ->when(!empty($lname) , function ($query) use ($lname) {
                return $query->where('lname', 'LIKE', "%{$lname}%");
            })
            ->when($from && $to, function ($query) use ($from,$to) {
                $fromDate = $this->convertToGregorianDate($from);
                $toDate   = $this->convertToGregorianDate($to);
                return $query->whereBetween('created_at', [$fromDate, $toDate]);
            });


        $frozenAssets = $frozenAssetsQuery->paginate(20)->withQueryString();

        $uniqueUserNames = FrozenAssets::select('user_id')
            ->groupBy('user_id')
            ->pluck('user_id')
            ->map(function ($userId) {
                return['id' => $userId, "name" => User::find($userId)->username];
            });

        return view('admin.frozenAssets.index',
            compact('frozenAssets', 'uniqueUserNames',"orderSumsFiltered",'orderSumsAll'));
    }

    public function wallTransactions(Request $request){

        [$user_id, $status, $from, $to, $lname, $type, $price ,$payFor] = $this->getFilteredParams($request);

        if(empty($user_id) and empty($type)
            and empty($from) and empty($to)
            and empty($payFor) and empty($price)
        ){
            $orderSumsFiltered = [] ;
        }
        else{
            $orderSumsFiltered = WalletTransaction::query()->with("user")->selectRaw('description, SUM(amount) as total')
                ->when($user_id > 0 , function ($query) use ($user_id) {
                    return $query->where('user_id', $user_id);
                })
                ->when($type > 0 , function ($query) use ($type) {
                    return $query->where('type', $type);
                })
                ->when(!empty($payFor) , function ($query) use ($payFor) {
                    return $query->where('description', 'LIKE', "%{$payFor}%");
                })
                ->when($price > 0 , function ($query) use ($price) {
                    return $query->where('amount', $price);
                })
                ->when($from && $to, function ($query) use ($from,$to) {
                    $fromDate = $this->convertToGregorianDate($from);
                    $toDate   = $this->convertToGregorianDate($to);
                    return $query->whereBetween('created_at', [$fromDate, $toDate]);
                })
                ->groupBy('description')
                ->get();

        }



        $orderSumsAll = WalletTransaction::query()->selectRaw('description, SUM(amount) as total')
            ->groupBy('description')
            ->get();




        $walletTransaction = WalletTransaction::query()->with("user")->latest()
            ->when($user_id > 0 , function ($query) use ($user_id) {
                return $query->where('user_id', $user_id);
            })
            ->when($type > 0 , function ($query) use ($type) {
                return $query->where('type', $type);
            })
            ->when(!empty($payFor) , function ($query) use ($payFor) {
                return $query->where('description', 'LIKE', "%{$payFor}%");
            })

            ->when($price > 0 , function ($query) use ($price) {
                return $query->where('amount', $price);
            })
            ->when($from && $to, function ($query) use ($from,$to) {
                $fromDate = $this->convertToGregorianDate($from);
                $toDate   = $this->convertToGregorianDate($to);
                return $query->whereBetween('created_at', [$fromDate, $toDate]);
            });


        $walletTransactions = $walletTransaction->paginate(20)->withQueryString();


        $uniqueUserNames = WalletTransaction::select('user_id')
            ->groupBy('user_id')
            ->pluck('user_id')
            ->map(function ($userId) {
                return['id' => $userId, "name" => User::find($userId)->username];
            });

        $payFores = WalletTransaction::query()->select('description')->groupBy('description')->get()->pluck("description");



        return view('admin.financials.wallet',
            compact('walletTransactions', 'uniqueUserNames','payFores',
                    'orderSumsFiltered','orderSumsAll'));



    }

    private function getFilteredParams($request)
    {
        // گرفتن پارامترهای جستجو
        $user_id = $request->user_id ?? null;
        $status  = $request->status  ?? -1;
        $from    = $request->from    ?? null;
        $to      = $request->to      ?? null;
        $payFor      = $request->payFor      ?? null;

        $lname              = $request->lname   ?? "";
        $type              = $request->type     ?? "";
        $price              = $request->price   ?? 0;

        return [$user_id, $status, $from, $to, $lname, $type, $price,$payFor];
    }
    private function getTotalSumByStatus(Request $request)
    {
        // گرفتن پارامترهای جستجو
        [$user_id,$status,$from,$to] = $this->getFilteredParams($request);

        if(empty($user_id) and empty($status) and empty($from)  and empty($to) ){
            $orderSumsFiltered = [] ;
        }else{
            $orderSumsFiltered = Order::selectRaw('status, SUM(payed) as total')
                ->when($user_id, function ($query) use ($user_id) {
                    return $query->where('user_id', $user_id);
                })
                ->when($status >= 0, function ($query) use ($status) {
                    return $query->where('status', $status);
                })
                ->when($from && $to, function ($query) use ($from,$to) {
                    $fromDate = $this->convertToGregorianDate($from);
                    $toDate   = $this->convertToGregorianDate($to);
                    return $query->whereBetween('created_at', [$fromDate, $toDate]);
                })
                ->groupBy('status')
                ->get();

        }


        $orderSumsAll = Order::selectRaw('status, SUM(payed) as total')
            ->groupBy('status')
            ->get();

        return [$orderSumsFiltered ,$orderSumsAll ];

    }
    private function getTableRows(Request $request)
    {
        [$user_id,$status,$from,$to] = $this->getFilteredParams($request);
        $orders = Order::query()->with("competitions");
        if ($user_id) {
            $orders->where('user_id', $user_id);
        }
        if ($status >=0) {
            $orders->where('status', $status);
        }
        if ($from && $to) {
            $fromDate = $this->convertToGregorianDate($from);
            $toDate   = $this->convertToGregorianDate($to);

            $orders->whereBetween('created_at', [$fromDate, $toDate]);
        }
        return $orders->latest()->paginate(20)->withQueryString();

    }




}

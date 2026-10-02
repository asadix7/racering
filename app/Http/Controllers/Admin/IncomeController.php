<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FrozenAssets;
use App\Models\Order;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\IncomeService;
use App\Traits\DateConverter;
use Illuminate\Http\Request;

class IncomeController extends Controller
{

    use DateConverter ;


    public function __construct(
        protected  IncomeService $incomeService
    )
    {
    }

    public function index(Request $request)
    {

        [$user_id,$status,$from,$to] = $this->getFilteredParams($request);

        // مجموع سفارش‌های موفق
        [$orderSumsFiltered , $orderSumsAll ] = $this->getTotalSumByStatus($request);


        $orders = $this->getTableRows($request);



        return view('admin.financials.income',
            compact('orders', 'orderSumsFiltered' , 'orderSumsAll'));
    }

    private function getTotalSumByStatus(Request $request)
    {

        return $this->incomeService->getTotalSumByStatus($request);

    }

    private function getTableRows(Request $request)
    {
        $itemsQuery =   $this->incomeService->getTableRows($request);
        return  $itemsQuery->paginate(20)->withQueryString();
    }

    private function getFilteredParams($request)
    {
        return $this->incomeService->getFilteredParams($request);
    }


}

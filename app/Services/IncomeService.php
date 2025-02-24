<?php

namespace App\Services;

use App\Enums\SiteEarnTypesEnum;
use App\Models\Competition\Competition;
use App\Models\Order;
use App\Models\SiteEarn;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Traits\DateConverter;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class IncomeService
{

    use DateConverter ;

    public function __construct()
    {
    }


    public function setIncomeFromTransaction(Order $order ,  float|int $site_earn_from_transaction)
    {
        $order->siteEarn()->create([
            'amount' => $site_earn_from_transaction,
            'type' =>SiteEarnTypesEnum::TAX_OF_PAYMENT->value,
        ]);

    }

    public function setIncomeFromVIPPromotion(Order $order, $realAmount)
    {
        $order->siteEarn()->create([
            'amount' => $realAmount,
            'type' =>SiteEarnTypesEnum::VIP->value,
        ]);
    }

    public function setIncomeFromCommissionOFCompetition(Competition $competition, float $commissionAmount)
    {
        // پیدا کردن آخرین رکورد درآمد مرتبط با مسابقه
        $income = $competition->siteEarn()
            ->where('type', SiteEarnTypesEnum::COMPETITION->value)
            ->orderBy('created_at', 'desc')
            ->first();

        if ($income) {
            // به‌روزرسانی مقدار کمیسیون
            $income->update([
                'amount' => $commissionAmount,
            ]);
        } else {
            // اگر رکوردی وجود ندارد، یک رکورد جدید ایجاد کنید
            $competition->siteEarn()->create([
                'amount' => $commissionAmount,
                'type' => SiteEarnTypesEnum::COMPETITION->value,
            ]);
        }
    }

    public function setIncomeFromCommissionOFCancellation(Competition $competition, float $commissionAmount)
    {
        $competition->siteEarn()->create([
            'amount' => $commissionAmount,
            'type' => SiteEarnTypesEnum::COMPETITION_CANCELLATION->value,
        ]);
    }

    public function getTableRows(Request $request)
    {
        [$user_id,$status,$from,$to] = $this->getFilteredParams($request);
        $items = SiteEarn::query()->with("earnable");
        if ($user_id) {
            $items->whereHasMorph('earnable',
                [Competition::class, Order::class],
                function ($query) use ($user_id){
                    $query->where('user_id', $user_id);
                }
            );
        }
        if ($status >=0) {
            $items->where('type', $status);
        }
        if ($from && $to) {
            $fromDate = $this->convertToGregorianDate($from);
            $toDate   = $this->convertToGregorianDate($to);

            $items->whereBetween('created_at', [$fromDate, $toDate]);
        }
        return $items->latest("id");
    }

    public function getTotalSumByStatus(Request $request)
    {
        // گرفتن پارامترهای جستجو
        [$user_id,$status,$from,$to] = $this->getFilteredParams($request);

        if(empty($user_id) and empty($status) and empty($from) and empty($to) ){
            $orderSumsFiltered = [] ;
        }
        else{
            $orderSumsFiltered = SiteEarn::selectRaw('type, SUM(amount) as total')
                ->when($user_id, function ($query) use ($user_id) {
                    return $query->whereHasMorph('earnable',
                        [Competition::class, Order::class],
                        function ($query) use ($user_id){
                            $query->where('user_id', $user_id);
                        }
                    );                })
                ->when($status >= 0, function ($query) use ($status) {
                    return $query->where('type', $status);
                })
                ->when($from && $to, function ($query) use ($from,$to) {
                    $fromDate = $this->convertToGregorianDate($from);
                    $toDate   = $this->convertToGregorianDate($to);
                    return $query->whereBetween('created_at', [$fromDate, $toDate]);
                })
                ->groupBy('type')
                ->get();

        }

        $orderSumsAll = SiteEarn::selectRaw('type, SUM(amount) as total')
            ->groupBy('type')
            ->get();

        return [$orderSumsFiltered ,$orderSumsAll ];



    }


    public function getFilteredParams($request)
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



}

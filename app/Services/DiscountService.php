<?php

namespace App\Services;

use App\Models\CompetitionDiscountCode;
use App\Models\Discount;
use App\Models\Plan;
use App\Models\User;
use App\Services\Order\OrderService;
use App\Services\Vip\DiscountCodeVIPService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class DiscountService
{
    protected  $discountRow ;
    public function __construct( protected DiscountCodeVIPService $discountCodeVIPService )  {

    }


    public function applyDiscount(Request $request, User $user , int $payFor)
    {
        // پیاده‌سازی تخفیف‌ها
        [$offValue, $discountType, $discountId] = $this->handeDiscountCodeCalculate($request , $payFor);

        $amount = (int)$request->get('amount');
        $offValue = min((int)$offValue, $amount);
        $mustPay = $amount - $offValue;

        $request->merge([
            'amount' => $mustPay,
            'discountType' => $discountType,
            'discountId' => $discountId,
            'offValue' => $offValue,
            'real_amount' => $mustPay + $offValue,
        ]);
        $discount = $discountType === (new Discount)->getMorphClass() ? Discount::find($discountId) : null;

        if ($discount)
        {
            $discount->decrement('quantity');
        }
        return $mustPay;
    }



    private function handeDiscountCodeCalculate(Request $request,int $payFor): array
    {
        $discountCode = $request->get("coupon");

        if(empty($discountCode)){
            return [0 , null, 0] ;
        }

        if($this->isBuyCompetitionTicket($payFor))
        {
            $competitionID =(int) $request->get("orderable_id");
            $row =  $this->calcDiscountCodeCompetitionOrganizer($discountCode,$competitionID);
//            $this->discountCodeVIPService->changeDiscountCodeStatusToReserved($row);
            return [ $row->value, $row->getMorphClass() , $row->id];
        }

        $row =  $this->calcAdminDiscountCode($discountCode);
        return  [$row->value  , $row->getMorphClass() , $row->id ];
    }

    private function isBuyCompetitionTicket(int $payFor): bool
    {
        return $payFor === OrderService::BUY_COMPETITION_TICKET ;
    }

    private function calcDiscountCodeCompetitionOrganizer($discountCode,$competitionID)
    {
        $row = $this->discountCodeVIPService->getValueOfDiscount($discountCode,$competitionID);

        if (is_null($row)){
            throw new Exception("کد فاقد اعتبار است ");
        }
        return  $row;
    }

    /**
     * Admin discount valid for tariffs / wallet: not bound to any competition,
     * inside its date range and within the user's age limits.
     */
    public function findAdminDiscount(string $discountCode): ?Discount
    {
        $age = auth()->user()->userAge();
        // an empty min/max age means "no limit"
        return Discount::query()
            ->where('name', $discountCode)
            ->doesntHave('competitions')
            ->where(fn ($q) => $q->whereNull('min_age')->orWhere('min_age', '<=', $age))
            ->where(fn ($q) => $q->whereNull('max_age')->orWhere('max_age', '>=', $age))
            ->where('start_at', '<=', date('Y-m-d'))
            ->where('end_at', '>=', date('Y-m-d'))
            ->first();
    }

    private function calcAdminDiscountCode(string $discountCode)
    {
        $row = $this->findAdminDiscount($discountCode);
        if (is_null($row)){
            throw new Exception("کد فاقد اعتبار است ");
        }
        if (isset($row->quantity) and $row->quantity < 1){
            throw new Exception("این کد ظرفیت ندارد ");
        }
        return  $row ;

    }

    public function changeDiscountCodeStatusToUsed(?string $discountType,?int $discountId)
    {
        if(is_null($discountType) && is_null($discountId)){
            return false;
        }
        if($discountType=="App\Models\CompetitionDiscountCode"){
            $this->discountCodeVIPService->changeDiscountCodeStatusToUsed($discountId);
        }
        Session::remove('off_code');
    }

    public function getDiscountData(?string $discountType,?int $discountId): array
    {
        if(is_null($discountType) && is_null($discountId)){
            return [];
        }
        if($discountType=="App\Models\CompetitionDiscountCode"){
            $row = $this->discountCodeVIPService->getValueOfDiscountWithID($discountId);

            $code =$row->code;
        }else{
            $row =  Discount::query()->find($discountId);
            $code =$row->value;

        }

        $value =number_format((float)$row->value);
        $id =$row->id;
        return  [ $value , $code, $id ];




    }


    public function reservedCode(?string $discountType,?int $discountId)
    {

        if(is_null($discountType) && is_null($discountId)){
            return false;
        }
        if($discountType=="App\Models\CompetitionDiscountCode"){
            $this->discountCodeVIPService->changeDiscountCodeStatusToReserve($discountId);
        }
    }




}

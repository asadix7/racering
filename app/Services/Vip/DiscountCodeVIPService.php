<?php

namespace App\Services\Vip;

use App\Enums\CompetitionDiscountCodeStatus;
use App\Models\City;
use App\Models\Competition\Competition;
use App\Models\CompetitionDiscountCode;
use App\Models\Discount;
use App\Models\FrozenAssets;
use App\Models\Province;
use App\Models\User;
use App\Models\WalletTransaction;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DiscountCodeVIPService
{
    public function __construct(
        protected  VIPService  $VIPService
    )
    {
    }


public function getCompetitionDiscountCodeList(Request $request, $user)
{

    $this->checkUserIsVip($user);

    $query = CompetitionDiscountCode::query()
        ->with("competition:id,title")
        ->where('user_id', $user->id);

    // اعمال فیلترهای مختلف
    if ($request->has('competition_id')) {
        $query->where('competition_id', $request->get('competition_id'));
    }

    if ($request->has('status')) {
        $query->where('status', $request->get('status'));
    }

    if ($request->has('s')) {
        $query->where('code', 'like', '%' . $request->get('s') . '%');
    }

    if ($request->has('amount_min')) {
        $query->where('amount', '>=', $request->get('amount_min'));
    }

    if ($request->has('amount_max')) {
        $query->where('amount', '<=', $request->get('amount_max'));
    }


    return $query;
}


public function createDiscountCode(User $user, int $competitionID, float $amount): CompetitionDiscountCode
{

    $this->checkUserIsVip($user);

    $competition = Competition::query()->findOrFail($competitionID);

    return DB::transaction(function () use ($user, $competition, $amount) {

        // بلوکه کردن مبلغ تخفیف از کیف پول
        $this->freezeAmountForDiscount($user, $competition, $amount);


        // ایجاد کد تخفیف
        $discountCode = CompetitionDiscountCode::create([
            'code' => $this->generateDiscountCode(),
            'user_id' => $user->id,
            'competition_id' => $competition->id,
            'amount' => $amount,
        ]);


        return $discountCode;
    });

}

/**
 * @throws \Exception
 */
protected function freezeAmountForDiscount(User $user, Competition $competition, float $amount): FrozenAssets
{
    // فرض می‌کنیم موجودی کافی است
    if ($user->wallet < $amount) {
        throw new Exception("موجودی کافی نیست .");
    }

    $user->wallet -= (int)$amount;
    $user->save();

    // بلوکه کردن مبلغ در جدول frozen_assets
    return FrozenAssets::create([
        'user_id' => $user->id,
        'competition_id' => $competition->id,
        'type' => 'discount', // نوع دارایی بلوکه‌شده
        'status' => 1, // وضعیت فعال
        'amount' => $amount,
    ]);

}

protected function generateDiscountCode(): string
{
    return strtoupper(bin2hex(random_bytes(8))); // تولید یک کد تخفیف تصادفی
}


private function checkUserIsVip($user)
{
    if (!$this->VIPService->isVIP($user)) {
        throw new \Exception("شما کاربر VIP نیستید ");
    }
}

public function allStatus(): array
{
    return CompetitionDiscountCodeStatus::all();
}

public function getValueOfDiscount(string $code ,int $competitionID)
{
    $competition = Competition::find($competitionID);
    $row = Discount::query()
        ->where('name', $code)
        ->where('start_at', '<=', date('Y-m-d'))
        ->where('end_at', '>=', date('Y-m-d'))->first();
    $user = auth()->user();
    $age = $user->userAge();
    if($row->min_age > $age or $row->max_age < $age){
        throw new Exception("شما در بازه سنی استفاده از این کد قرار ندارید");
    }
    if (isset($row->quantity) and $row->quantity < 1){
        throw new Exception("این کد ظرفیت ندارد ");
    }
    if (is_null($row)){
        throw new Exception("کد فاقد اعتبار است ");
    }
    if (!is_null($user->city) and !$row->cities->isEmpty()){
        if (!in_array($user->city->id,$row->cities->pluck('id')->toArray())){
            throw new Exception("کد وارد شده برای شهر دیگری قابل استفاده است ");

        }

    }
    if (!is_null($user->province) and !$row->provinces->isEmpty()){
        if (!in_array($user->province->id,$row->provinces->pluck('id')->toArray())){
            throw new Exception("کد وارد شده برای استان دیگری قابل استفاده است ");

        }

    }

    if (!$row->competitions->isEmpty()){
        // dd($row->competitions->pluck('id'));
        if (!in_array($competition->id,$row->competitions->pluck('id')->toArray())){
            throw new Exception("کد وارد شده برای مسابقه دیگری قابل استفاده است ");

        }

    }
    return  $row ;

}

public function getValueOfDiscountWithID(int $id)
{
    return CompetitionDiscountCode::query()->find($id);
}

public function changeDiscountCodeStatusToReserved(CompetitionDiscountCode $item)
{
    $item->status = CompetitionDiscountCodeStatus::RESERVED->value ;
        $item->save();
    }

public function changeDiscountCodeStatusToReserve(mixed $discountId)
{
    $discountRow =  CompetitionDiscountCode::query()->find($discountId);
    if(!$discountRow){
        return false;
    }

    $this->changeDiscountCodeStatusToReserved($discountRow);

}



public function changeDiscountCodeStatusToUsed($discountId)
{

    $discountRow =  CompetitionDiscountCode::query()->find($discountId);
    if(!$discountRow){
        return false;
    }
    $discountRow->status =CompetitionDiscountCodeStatus::USED->value ;
        $discountRow->save();
    }




public function deleteDiscountCode(User $user, int $id)
{
    $discount = CompetitionDiscountCode::query()->where('id', $id)
        ->where('user_id', $user->id)
        ->where('status', CompetitionDiscountCodeStatus::UN_USED->value)
            ->first();

        if (!$discount) {
            throw new \Exception("کد مورد نظر یافت نشد ");
        }

        DB::transaction(function () use ($user, $discount) {

            $frozenAsset = FrozenAssets::query()->where('user_id', $discount->user_id)
                ->where('competition_id', $discount->competition_id)
                ->where('amount', $discount->amount)
                ->where('type', 'discount')
                ->first();

            if (!$frozenAsset) {
                throw new \Exception("قبلا حذف شده ");
            }

            $frozenAsset->delete();

            $user->wallet += $discount->amount;
            $user->save();

            WalletTransaction::create([
                'data' => json_encode(["walletBalance"=>$user->wallet]),
                'user_id' => $user->id,
                'amount' => $discount->amount,
                'description' => ' بازگشت وجه بلاک شده بخاطر  ساخت کد تخیفیف شرکت در مسابقه ',
                'type' => WalletTransaction::CREDIT, // کسر به کیف پول
                'transactionable_id' => $discount->id,
                'transactionable_type' => morphName($discount),
            ]);



            $discount->delete();

        });
    }


public function getStatus(CompetitionDiscountCode $discountCode)
{

    return CompetitionDiscountCodeStatus::getStatusName($discountCode->status);

}


}

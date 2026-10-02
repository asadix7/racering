<?php

namespace App\Services\Vip;

use App\Exceptions\UserNotLoggedInException;
use App\Models\Competition\Competition;
use App\Models\CompetitionDiscountCode;
use App\Models\Enums\CompetitionDiscountCodeStatus;
use App\Models\FrozenAssets;
use App\Models\Options;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DiscountCodeService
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

    protected function freezeAmountForDiscount(User $user, Competition $competition, float $amount): FrozenAssets
    {
        // فرض می‌کنیم موجودی کافی است
        if ($user->wallet < $amount) {
            throw new \Exception("Insufficient funds in wallet.");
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

    public function applyDiscountCode(User $user, Competition $competition, string $code)
    {
        $discount = DiscountCode::where('code', $code)
            ->where('competition_id', $competition->id)
            ->first();

        if (!$discount) {
            throw new \Exception("Invalid discount code.");
        }

        // اعمال تخفیف و کاهش مبلغ بلوکه شده از کیف پول کاربر VIP
        DB::transaction(function () use ($user, $discount) {
            // بررسی اینکه آیا موجودی کافی برای بلوکه‌شدن هست
            $frozenAsset = FrozenAssets::where('user_id', $discount->user_id)
                ->where('competition_id', $discount->competition_id)
                ->where('type', 'discount')
                ->firstOrFail();

            if ($frozenAsset->amount < $discount->amount) {
                throw new \Exception("Insufficient frozen assets for this discount.");
            }

            // کاهش مقدار بلوکه‌شده
            $frozenAsset->amount -= $discount->amount;
            if ($frozenAsset->amount == 0) {
                $frozenAsset->status = 0; // غیرفعال‌سازی دارایی بلوکه‌شده
            }
            $frozenAsset->save();

            // اعمال تخفیف به ثبت‌نام کاربر
            $user->wallet -= $discount->amount;
            $user->save();
        });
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


}

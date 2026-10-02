<?php

namespace App\Rules;

use App\Models\Discount;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\Rule;

class ValidateAdminDicounts implements Rule
{
    protected $name;

    public function __construct($name)
    {
        $this->name = $name;
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {

        $now = Carbon::now();
        // جستجو در دیتابیس برای بررسی تخفیف معتبر با توجه به نام و بازه زمانی
        $discount = Discount::where('name', $this->name)
            ->where('start_at', '<=', $now)
            ->where('end_at', '>=', $now)
            ->first();

    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'کد تخفیف معتبر نیست یا خارج از بازه زمانی مجاز است.';
    }
}

<?php

namespace App\Rules;

use App\Models\Discount;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\Rule;

class ValidateAdminDiscounts implements Rule
{
    protected $code;

    public function __construct($code)
    {
        $this->code = $code;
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

        $discount = Discount::where('name', $this->code)
            ->where('start_at', '<=', $now)
            ->where('end_at', '>=', $now)
            ->first();

        return $discount !== null;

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

<?php

namespace App\Rules;

use App\Models\Discount;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\Rule;

class EmailOrPhone implements Rule
{

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {

        return filter_var($value, FILTER_VALIDATE_EMAIL) || preg_match('/^(\+98|0)?9\d{9}$/', $value);

    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'لطفاً یک ایمیل یا شماره موبایل معتبر وارد کنید.';
    }
}

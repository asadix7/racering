<?php

namespace App\Rules\TimeStamps;

use Carbon\Carbon;
use Illuminate\Contracts\Validation\Rule;

class AfterNow implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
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
        return Carbon::now()->diffInMinutes(Carbon::createFromTimestamp((int)$value), false) >= 0;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'زمان انتخابی باید بعد از زمان حال باشد';
    }
}

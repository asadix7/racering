<?php

namespace App\Rules\api;

use Illuminate\Contracts\Validation\Rule;

class shebaValidation implements Rule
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
        $trimChars = preg_replace('/\s+/', '', trim($value, 'IR-'));
        return (is_numeric($trimChars) && strlen($trimChars) == 24);
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'شماره شبا معتبر نمیباشد';
    }
}

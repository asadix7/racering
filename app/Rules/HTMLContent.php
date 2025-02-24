<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class HTMLContent implements Rule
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
        return !empty(trim(html_entity_decode(strip_tags($value)), " \t\n\r\0\x0B\xC2\xA0"));
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'فیلد :attribute الزامی است';
    }
}

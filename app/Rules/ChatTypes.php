<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class ChatTypes implements Rule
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
    public function passes($attribute, $value): bool
    {
        $types   = ['text', 'photo', 'video', 'audio', 'document'];
        $message = json_decode($value, true);
        if (in_array($value, $types)) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message(): string
    {
        return 'نوع پیام ارسال شده نامعتبر است';
    }
}

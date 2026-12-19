<?php

namespace App\Rules;

use App\Models\User;
use Illuminate\Contracts\Validation\Rule;

class ChatId implements Rule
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
        $userTypes = ['User'];
        $exp       = explode('_', $value);
        if (count($exp) == 2 && is_numeric(@$exp[1]) && in_array(@$exp[0], $userTypes)) {
            if (@$exp[0] = 'User') {
                return User::whereKey($exp[1])->where('type', '<>', 0)->where('id', '<>', auth()->id())->exists();
            }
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
        return 'chat_id معتبر نمیباشد';
    }
}

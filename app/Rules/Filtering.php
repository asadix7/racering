<?php

namespace App\Rules;

use App\Models\BadWord;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Str;

class Filtering implements Rule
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
     * @param string $attribute
     * @param mixed $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        $badWords = BadWord::all()->pluck('words')->toArray();
        return !Str::contains($value, $badWords);
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'کلمات غیر مجاز';
    }
}

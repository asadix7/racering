<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class Winner implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public $competition;
    public function __construct($competition)
    {
        $this->competition = $competition;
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
        return in_array($value, ['host', 'tie', 'guest']) && !($this->competition->type == '1' && $value == 'tie');
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'وضعیت برنده مشخص نمیباشد';
    }
}

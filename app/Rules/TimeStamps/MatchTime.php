<?php

namespace App\Rules\TimeStamps;

use Carbon\Carbon;
use Illuminate\Contracts\Validation\Rule;

class MatchTime implements Rule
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
        // Unofficial competitions have no official start: any future time is fine
        if ($this->competition->is_fake) {
            return true;
        }

        return (int) Carbon::parse($this->competition->start_at)->diffInMinutes(Carbon::createFromTimestamp($value, date_default_timezone_get()), false) >= 0;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'زمان تعیین شده باید بعد از زمان شروع تورنومنت باشد';
    }
}

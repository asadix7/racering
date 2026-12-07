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
    private ?string $label;

    /**
     * @param  string|null  $label  field name used in the error message (e.g. "ساعت و تاریخ شروع مسابقه")
     */
    public function __construct(?string $label = null)
    {
        $this->label = $label;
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
        return (int) Carbon::now()->diffInMinutes(Carbon::createFromTimestamp((int)$value, date_default_timezone_get()), false) >= 0;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return $this->label
            ? "{$this->label} باید پس از زمان حال باشد"
            : 'زمان انتخابی باید بعد از زمان حال باشد';
    }
}

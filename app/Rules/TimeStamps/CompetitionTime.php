<?php

namespace App\Rules\TimeStamps;

use App\Models\Competition\Competition;
use Illuminate\Contracts\Validation\Rule;

class CompetitionTime implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public $competition;
    public function __construct(Competition $competition)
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
        // Allow change Start Time for all user
        return  true;


        return $this->competition->canUpdateStartAt() || auth()->user()->isAdmin();
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'زمان شروع مسابقه غیرقابل تغییر است';
    }
}

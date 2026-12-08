<?php

namespace App\Rules\TimeStamps;

use App\Enums\CompetitionAdminPermission;
use App\Models\Competition\Competition;
use App\Models\Traits\MatchModelTrait;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\Rule;

class MatchTimeBeforeEndTime implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public Competition  $competition;

    private  $match;
    /**
     * @var \Illuminate\Database\Eloquent\HigherOrderBuilderProxy|mixed
     */
    private mixed $deadLineTime;

    public function __construct($competition ,$match)
    {
        $this->competition = $competition;
        $this->match = $match;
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
        /** @var MatchModelTrait $match */
        $match        = $this->match;
        $deadLineTime = $match->getWhenMatchMustFinished();

        // the organizer still has to schedule a match whose stage deadline is over
        if ($this->competition->canManage(CompetitionAdminPermission::SET_TIME->value) && $match->isPastDeadline()) {
            return true;
        }


        if (!is_null($deadLineTime)) {

            $this->deadLineTime = $deadLineTime;

            return Carbon::createFromTimestamp($value, date_default_timezone_get())->lessThanOrEqualTo(Carbon::parse($deadLineTime));
        }


        return  true;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        $pdate = Pdate($this->deadLineTime);
        return "زمان تعیین شده باید قبل از زمان پایان  این مرحله یعنی  {$pdate}   باشد";
    }
}

<?php

namespace App\Rules\TimeStamps;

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

    private $competitionType;
    private  $match;
    /**
     * @var \Illuminate\Database\Eloquent\HigherOrderBuilderProxy|mixed
     */
    private mixed $deadLineTime;

    public function __construct($competition ,$match)
    {
        $this->competition = $competition;
        $this->match = $match;

        $this->competitionType = $competition->type;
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
        if ($this->competitionType == 3) {

            $deadLineTime = $this->competition->CompetitionGroups()->first()->end_at;
           /* if (Carbon::createFromTimestamp(now())->lessThanOrEqualTo(Carbon::parse($deadLineTime))) {
                return Carbon::createFromTimestamp($value)->lessThanOrEqualTo(Carbon::parse($deadLineTime));
            }*/
        }
        else{
            /** @var MatchModelTrait $match */
            $match = $this->match ;
            $deadLineTime = $match->getWhenMatchMustFinished();

        }


        if (!is_null($deadLineTime)) {

            $this->deadLineTime = $deadLineTime;

            return Carbon::createFromTimestamp($value)->lessThanOrEqualTo(Carbon::parse($deadLineTime));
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

<?php

namespace App\Competition\Commands;

use App\Competition\Commands\Traits\CompetitionMatchesTrait;
use App\Competition\CompetitionStrategyFactory;
use App\Competition\Interfaces\Command;
use App\Models\Competition\Competition;
use App\Models\Competition\Elimination\MatchesDeadLine;
use App\Notifications\Match\DeadLineOfMatchesSet;
use App\Rules\TimeStamps\AfterNow;
use App\Rules\TimeStamps\MatchTime;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SetTimeCompetitionCommand implements Command
{
    use CompetitionMatchesTrait;
    public const SetEndTimeForMatches         = "set-time-grouping";
    public const ThisTimeForMatch             = "1";
    public const THisTimeForDeadLineOFMatches = "2";
    /**
     * @var mixed
     */
    private $selectedTime;
    private $weekData;
    protected $user;
    protected $request;


    public function __construct(Request $request)
    {
        $this->request = $request;
    }


    /**
     * @param  Competition $competition
     * @return array
     */
    public function execute($competition)
    {
        $this->user = Auth()->user();


        $this->validator($competition);
        $this->setStartAt($this->request->get('start_at'));

        return  $this->InvokSetTime($this->request, $competition);
    }


    /**
     * @param  mixed  $start_at
     */
    public function setStartAt($start_at): void
    {
        $this->selectedTime = Carbon::createFromTimestamp($start_at)->toDateTimeString();
    }
    private function validator(Competition $competition)
    {
        $validator = Validator::make($this->request->all(), [
            'match_id' => ['required', 'string'],
            'start_at' => ['required', 'integer', new MatchTime($competition), new AfterNow()],
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        if ($competition->isEnd()) {
            throw new Exception("مسابقه به اتمام رسیده ");
        }
    }
    private function InvokSetTime(Request $request, Competition $competition)
    {
        //Set time for whole Match should end
        if ($request->match_id == "" . self::SetEndTimeForMatches . "") {
            if ($competition->is_fake) {
                // Unofficial: no draw / start; just keep the deadline of the chosen stage
                MatchesDeadLine::query()->updateOrCreate(
                    ['competition_id' => $competition->id, 'step' => (int) $request->get('step', 1)],
                    ['end_at' => $this->selectedTime]
                );
                return [
                    'ok'       => true,
                    'isLeague' => 0,
                    'msg'      => 'زمان موردنظر با موفقیت تنظیم شد',
                    'time'     => verta($this->selectedTime)->format('Y-n-j H:i'),
                    'match_id' => $request->match_id,
                ];
            }
            $this->setEndTimeForMatches($request, $competition);

            $previous_id = $competition->isLeague() ? (int)$request->WeekId : 0;
            $this->SentNotifForALlParticipants($request, $competition);
        }
        return [
            'ok'       => true,
            'isLeague' => $previous_id ?? 0,
            'msg'      => 'زمان موردنظر با موفقیت تنظیم شد',
            'time'     => verta($this->selectedTime)->format('Y-n-j H:i'),
            'match_id' => $request->match_id // Returned so the JS callback can easily find the row
        ];
    }

    private function setEndTimeForMatches(Request $request, Competition $competition)
    {
        switch ($competition->type) {
            case CompetitionStrategyFactory::LEAGUE_TYPE_NUMBER:
                $this->setEndTimeForLeagueMatches($request, $competition);
                break;
            case CompetitionStrategyFactory::GROUP_TYPE_NUMBER:
                $this->setTimeEndForGroupingMatches($competition);
                break;
            default:
            case CompetitionStrategyFactory::ELIMINATION_TYPE_NUMBER:
                $this->setTimeEndForEliminationMatches($competition);
                break;
        }
    }

    private function setTimeEndForGroupingMatches(Competition $competition)
    {
        $competition->CompetitionGroups()->update(['end_at' => $this->selectedTime]);

        if ($competition->is_online) {
            $competition->CompetitionGroupMatches()->update(['start_at' => $this->selectedTime, "status" => 7]);
        }
    }

    private function setEndTimeForLeagueMatches(Request $request, Competition $competition)
    {
        $weekdId                = (int)$request->WeekId;
        $this->weekData         = $competition->LeagueWeeks()->where(["id" => $weekdId])->first();
        $this->weekData->end_at = $this->selectedTime;
        $this->weekData->save();

        if ($competition->is_online) {
            $competition->matches()->update(['start_at' => $this->selectedTime, "status" => 7]);
        }
    }

    private function SentNotifForALlParticipants(Request $request, Competition $competition)
    {
        $participants = $competition->participants()->with('user')->get();
        foreach ($participants as $participant) {
            $participant->user->notify(
                new DeadLineOfMatchesSet($competition, $this->selectedTime, $this->weekData)
            );
        }
    }

    private function setTimeEndForEliminationMatches(Competition $competition)
    {
        $step = $competition->countSteps();

        $analytics_meta = MatchesDeadLine::query()->updateOrCreate(
            [
            'competition_id' => $competition->id,
            'step'           => $step,
        ],
            [
                'end_at' => $this->selectedTime,
            ]
        );
    }
}

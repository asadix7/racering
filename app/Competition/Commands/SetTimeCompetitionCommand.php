<?php

namespace App\Competition\Commands;

use App\Competition\Commands\Traits\CompetitionMatchesTrait;
use App\Competition\CompetitionStrategyFactory;
use App\Competition\Interfaces\Command;
use App\Enums\CompetitionLogStatus;
use App\Models\Competition\Competition;
use App\Models\Competition\Elimination\MatchesDeadLine;
use App\Notifications\Channels\LogChannel;
use App\Notifications\Match\DeadLineOfMatchesSet;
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
    // The stage deadline picker starts one hour ahead; allow some slack for the time spent in the popup
    public const MinMinutesBeforeDeadline     = 30;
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
        $this->selectedTime = Carbon::createFromTimestamp($start_at, date_default_timezone_get())->toDateTimeString();
    }
    private function validator(Competition $competition)
    {
        $validator = Validator::make($this->request->all(), [
            'match_id' => ['required', 'string'],
            'start_at' => ['required', 'integer', new MatchTime($competition), function ($attribute, $value, $fail) {
                if (Carbon::now()->diffInMinutes(Carbon::createFromTimestamp((int) $value, date_default_timezone_get()), false) < self::MinMinutesBeforeDeadline) {
                    $fail('زمان پایان مرحله باید حداقل ' . self::MinMinutesBeforeDeadline . ' دقیقه بعد از زمان حال باشد');
                }
            }],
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
                $step = (int) $request->get('step', 1);
                MatchesDeadLine::query()->updateOrCreate(
                    ['competition_id' => $competition->id, 'step' => $step],
                    ['end_at' => $this->selectedTime]
                );
                $this->logDeadLine($competition, 'مرحله ' . $step);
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
        // a group competition that reached its knockout phase keeps deadlines per elimination step
        switch ($competition->WhatTypeOfMatchingIs()) {
            case CompetitionStrategyFactory::LeagueMatches:
                $this->setEndTimeForLeagueMatches($request, $competition);
                $this->logDeadLine($competition, 'هفته ' . $this->weekData->week);
                break;
            case CompetitionStrategyFactory::GroupingMatches:
                $this->setTimeEndForGroupingMatches($competition);
                $this->logDeadLine($competition, 'مرحله گروهی');
                break;
            default:
            case CompetitionStrategyFactory::EliminationMatches:
                $step = $this->setTimeEndForEliminationMatches($competition);
                $this->logDeadLine($competition, 'مرحله ' . $step);
                break;
        }
    }

    // Entry in the competition's «گزارشات» tab
    private function logDeadLine(Competition $competition, string $stage): void
    {
        $time = verta($this->selectedTime);

        (new LogChannel())->invokeStoreLog([
            'competition_id' => $competition->id,
            'type'           => CompetitionLogStatus::SetTimeForMatch,
            'data'           => "مهلت پایان بازی‌های {$stage} تا تاریخ {$time->format('Y-m-d')} و ساعت {$time->format('H:i')} تعیین شد.",
        ]);
    }

    private function setTimeEndForGroupingMatches(Competition $competition)
    {
        $competition->CompetitionGroups()->update(['end_at' => $this->selectedTime]);
    }

    private function setEndTimeForLeagueMatches(Request $request, Competition $competition)
    {
        $weekdId                = (int)$request->WeekId;
        $this->weekData         = $competition->LeagueWeeks()->where(["id" => $weekdId])->first();
        $this->weekData->end_at = $this->selectedTime;
        $this->weekData->save();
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

    private function setTimeEndForEliminationMatches(Competition $competition): int
    {
        $step = $competition->countSteps();

        MatchesDeadLine::query()->updateOrCreate(
            [
            'competition_id' => $competition->id,
            'step'           => $step,
        ],
            [
                'end_at' => $this->selectedTime,
            ]
        );

        return (int) $step;
    }
}

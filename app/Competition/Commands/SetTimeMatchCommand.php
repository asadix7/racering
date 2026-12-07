<?php

namespace App\Competition\Commands;

use App\Competition\Commands\Traits\CompetitionMatchesTrait;
use App\Competition\Interfaces\Command;
use App\Models\Competition\Competition;
use App\Models\MatchTimeConversation;
use App\Models\Traits\MatchModelTrait;
use App\Notifications\Match\MatchTimeSet;
use App\Notifications\Match\SetMatchStartTimeByOwnerNotification;
use App\Notifications\SetMatchStartTimeByCompetitor;
use App\Rules\TimeStamps\AfterNow;
use App\Rules\TimeStamps\MatchTime;
use App\Rules\TimeStamps\MatchTimeBeforeEndTime;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;

class SetTimeMatchCommand implements Command
{
    use CompetitionMatchesTrait;

    protected $user;
    protected $request;
    private $selectedTime;
    /**
     * @var null
     */
    private $match;

    /**
     * @param  Request  $request
     * @param  Competition $competition
     * @return array
     */

    public function __construct(Request $request)
    {
        $this->request = $request;
    }


    public function execute($competition)
    {
        $this->user = Auth()->user();

        $this->match = $this->getMatchData($competition, $this->request->match_id);

        if ($this->request->get("isThird")) {
            return  $this->setRequestForOwnerSetTime($competition, $this->match);
        }

        return  $this->playerMatchConversionProcess($competition);
    }

    protected function setRequestForOwnerSetTime(Competition $competition, $match)
    {
        /** @var MatchModelTrait $match */

        $matchTimeConversation = $match->getMatchTimeConversation()->get();

        if ($matchTimeConversation->count() < 2) {
            throw new Exception('زمان درخواست برای تایید مدیریت نرسیده است  ');
        }

        $owner = $competition->user()->first();

        Notification::send($owner, new SetMatchStartTimeByOwnerNotification($competition, $match, $matchTimeConversation));


        $this->setNewMatchTimeConversations($match, $this->request->participantId, $this->user->id);


        return [
            'ok'  => true,
            'msg' => 'درخواست ثبت شد ',
        ];
    }


    protected function playerMatchConversionProcess($competition)
    {
        $this->validator($competition, $this->match);
        $this->IsAllowSetTime($competition);
        $this->setStartAt($this->request->get('start_at'));
        return  $this->invokeSetTime($this->request, $competition);
    }

    protected function getMatchData($competition, $match_id)
    {
        /** @var MatchModelTrait $match */
        $match = $this->getMatch($competition, $match_id);

        if (!$match->hasUserParticipation($this->user->id)
            || (!$competition->canManage(\App\Enums\CompetitionAdminPermission::SET_TIME->value) && !in_array($this->user->id, $match->getPlayerUserIDs()))) {
            throw new Exception('شما مجوز انجام این فعالیت رو ندارید ');
        }
        return $match;
    }

    private function invokeSetTime(Request $request, Competition $competition)
    {
        if ($competition->canManage(\App\Enums\CompetitionAdminPermission::SET_TIME->value)) {
            $previous_id = $this->FinalTimeForMatchProcess($request, $competition);
        } else {
            $this->setMatchConversionProcess($request, $competition);
        }

        return [
            'ok'       => true,
            'isLeague' => $previous_id ?? 0,
            'msg'      => 'زمان موردنظر با موفقیت تنظیم شد',
            'time'     => verta($this->selectedTime)->format('Y-n-j H:i'),
        ];
    }

    public function setStartAt($start_at): void
    {
        $this->selectedTime = Carbon::createFromTimestamp($start_at, date_default_timezone_get())->toDateTimeString();
    }


    private function validator(Competition $competition, $match)
    {
        $rules = [
            'match_id' => ['required', 'string'],
            'start_at' => ['required', 'integer', new MatchTime($competition),
                new AfterNow(), new MatchTimeBeforeEndTime($competition, $match)],
        ];

        if (!$competition->canManage(\App\Enums\CompetitionAdminPermission::SET_TIME->value)) {
            $rules['participantId'] = ['required', 'string'];
        }

        $validator = Validator::make($this->request->all(), $rules);


        $validator->setAttributeNames([
            'participantId' => 'شناسه شرکت‌کننده',
        ]);
        $validator->setCustomMessages([
            'participantId.required' => 'پارامتر :attribute نمی‌تواند خالی باشد.',
        ]);


        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }



    private function FinalTimeForMatchProcess(Request $request, Competition $competition)
    {
        $MatchTime = $this->selectedTime;
        $match     = $this->setTimeForMatches($competition, $request->match_id, $MatchTime);
        //Sent Notif For all Participant

        foreach ($match->getParticipantUsers() as $participant) {
            optional($participant->user)->notify(new MatchTimeSet($competition, $MatchTime, $match));
        }
        return  $competition->isLeague() ? optional($match->leagueWeeks)->id ?? 0 : 0;
    }

    private function setTimeForMatches(Competition $competition, $match_id, $selectedTime)
    {
        /** @var MatchModelTrait $match */
        $match = $this->match;

        $match->status   = 7;
        $match->start_at = $selectedTime;
        $match->save();

        return $match;
    }



    private function setMatchConversionProcess(Request $request, Competition $competition)
    {
        /** @var MatchModelTrait $match */
        $match = $this->match;


        $this->checkMatchCanHaveTime($match);

        $playerRole = $match->getUserRoleInMatch($this->user->id);

        $playerName = $match->$playerRole->displayName();

        $this->setNewMatchTimeConversations($match, $request->participantId, $this->user->id);

        if ($match->getCompetitorInMatch($this->user->id)->user()->exists()) {
            $MatchTitle = $match->getNameOfStep();
            $match->getCompetitorInMatch($this->user->id)->user->notify(new SetMatchStartTimeByCompetitor($competition, $this->selectedTime, $playerName, $match));
        }
    }
    private function setTimeEndForGroupingMatches(Competition $competition)
    {
        $competition->CompetitionGroups()->update(['end_at' => $this->selectedTime]);
    }
    private function checkMatchCanHaveTime($match)
    {
        /** @var MatchModelTrait $match */

        if (is_null($match) || empty($match)) {
            throw new Exception('خطا در تشخیص مسابقه ');
        }
        if (!$match->allowSetTime()) {
            throw new Exception('اجازه ثبت زمان ندارید ');
        }
    }
    private function IsAllowSetTime(Competition $competition)
    {
        if ($competition->canManage(\App\Enums\CompetitionAdminPermission::SET_TIME->value)) {
            return true;
        }
        if (!$this->checkOwnerParticipantId($this->request->participantId, $this->user->id)) {
            throw new Exception('شما دسترسی این درخواست را ندارید');
        }
    }
    private function setNewMatchTimeConversations($match, $participantId, $userID)
    {
        $conversation = new MatchTimeConversation([
            'participant_id' => $participantId,
            'start_at'       => $this->selectedTime,
            'user_id'        => $userID,
            'status'         => isAdmin() ? 1 : 0, //Pending
        ]);
        /** @var MatchModelTrait $match */
        $match->matchTimeConversations()->save($conversation);
    }
}

<?php

namespace App\Competition\Commands;

use App\Competition\Commands\Traits\CompetitionMatchesTrait;
use App\Competition\Interfaces\Command;
use App\Models\Competition\Competition;
use App\Models\Traits\MatchModelTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AcceptMatchTimeCommand implements Command
{
    use CompetitionMatchesTrait;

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
        $this->isOwner($competition);
        return  $this->handel($this->request, $competition);
    }

    private function validator(Competition $competition)
    {
        $validator = Validator::make($this->request->all(), [
            'participantId' => ['required', 'string'],
            'match_id'      => ['required', 'string'],
            'lastId'        => ['required', 'integer'],
        ]);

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

    private function handel(Request $request, Competition $competition)
    {
        /** @var MatchModelTrait $match */

        $match = $this->getMatch($competition, $request->match_id, $request->participantId);
        $this->checkMatchCanHaveTime($match);



        $competitorID = $match->getCompetitorInMatch($this->user->id)->participant_id ?? 0;

        if (!$competitorID) {
            throw new Exception('اطلاعات درخواست درست نیست');
        }

        $activeConversation = $this->getLastMatchTimeConversations($match, $competitorID);



        DB::transaction(function () use ($match, $activeConversation) {
            $match->start_at = $activeConversation->start_at;
            $match->save();

            $activeConversation->status = 1;
            $activeConversation->save();
        });



        return [
            'ok'  => true,
            'msg' => 'زمان موردنظر با موفقیت تنظیم شد',
        ];
    }

    private function setTimeEndForGroupingMatches(Competition $competition)
    {
        $competition->CompetitionGroups()->update(['end_at' => $this->selectedTime]);
    }

    private function checkMatchCanHaveTime($match)
    {
        /** @var MatchModelTrait $match */

        if ($match->haveStartTime()) {
            throw new Exception('زمان مسابقه ثبت شده است  ');
        }
        if ($match->isEnd()) {
            throw new Exception('مسابقه تمام شده اجازه ثبت زمان ندارید ');
        }
    }


    private function isOwner(Competition $competition)
    {
        if (!$this->checkOwnerParticipantId($this->request->participantId, $this->user->id)) {
            throw new Exception('شما دسترسی این درخواست را ندارید');
        }
    }

    private function getLastMatchTimeConversations($match, int $competitorID)
    {
        /** @var MatchModelTrait $match */
        $activeConversation = $match->matchTimeConversations()->where(['status' => 0, 'user_id' => $competitorID])->latest()->first();
        if ($activeConversation->count() <= 0) {
            throw new Exception('زمان مسابقه ثبت شده است  ');
        }

        return  $activeConversation;
    }
}

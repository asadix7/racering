<?php

namespace App\Competition\Commands;

use App\Competition\CompetitionStrategyFactory;
use App\Competition\Interfaces\Command;
use App\Enums\CompetitionLogStatus;
use App\Events\CreateEliminationMatches;
use App\Models\Competition\Competition;
use App\Notifications\Channels\LogChannel;
use Exception;
use Illuminate\Http\Request;

class ShuffleCompetitionCommand implements Command
{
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
        if ($competition->is_team || Competition::query()->whereKey($competition->id)->where('is_team', 1)->exists()) {
            app(\App\Services\Competition\TeamCompetitionDraw::class)->draw($this->user, $competition);
            return ['ok' => true, 'msg' => 'قرعه‌کشی تیمی انجام شد'];
        }


        if (!$competition->canShuffle()) {
            throw new Exception('در حال حاضر این امکان وجود ندارد ');
        }


        $shuffle = $this->invokeShuffleAction($competition);


        if ($shuffle) {
            $this->setCompetitionLogChanges($competition);
        }

        return [
            'ok'  => (bool)$shuffle,
            'msg' => $shuffle ? 'مسابقات با موفقیت شافل شد' : 'مشکلی در شافل رخ داد',
        ];
    }




    public function invokeShuffleAction(Competition $competition)
    {
        if ($competition->is_team || Competition::query()->whereKey($competition->id)->where('is_team', 1)->exists()) {
            throw new Exception('قرعه‌کشی تیمی فقط از مسیر اختصاصی مجاز است.');
        }
        // گرفتن مرحله فعلی مسابقه
        $currentStep = $competition->currentStep($competition);


        if ($currentStep == Competition::FIRST_STEP) {

            $participants = $this->getCompetitionParticipants($competition);

            //$this->clearPreviousMatches($competition);

            $this->processParticipants($competition, $participants);
        }

        $forceShuffle = isAdmin() ;
        $shuffled = $competition->shuffleAction();
        $competition->autoResolveByes();
        return $shuffled;
    }


    private function getCompetitionParticipants(Competition $competition)
    {
        switch ($competition->type) {
            case CompetitionStrategyFactory::GROUP_TYPE_NUMBER:
                if ($competition->step == CompetitionStrategyFactory::FinishGroupingMatchesStep) {
                    return $this->getGroupParticipants($competition);
                }
                break;
            default:
                return $competition->participants()->get();
        }
    }


    private function getGroupParticipants(Competition $competition)
    {
        return $competition->CompetitionGroups()
            ->withNextStepParticipants()
            ->get()
            ->pluck('participants')
            ->flatten();
    }

    private function clearPreviousMatches(Competition $competition)
    {
        $competition->CompetitionEliminationMatches()->delete();
    }

    private function processParticipants(Competition $competition, $participants)
    {

        event(new CreateEliminationMatches($participants->pluck('id')->toArray(),$competition));

    }




    protected function setCompetitionLogChanges(Competition $competition)
    {
        $log = new LogChannel();
        $log->invokeStoreLog([
            'competition_id' => $competition->id,
            'type'           => CompetitionLogStatus::shuffell,
            'data'           => "تغییرات براکت ( شافل ) صورت گرفت ثبت شد ",
        ]);
    }




}

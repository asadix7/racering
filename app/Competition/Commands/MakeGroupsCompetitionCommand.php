<?php

namespace App\Competition\Commands;

use App\Competition\Interfaces\Command;
use App\Models\Competition\Competition;
use App\Models\Competition\Competition_logs;
use App\Models\Competition\Grouping\CompetitionGroup;
use App\Models\Competition\Grouping\GroupMatch;
use App\Models\Participant;
use App\Services\CompetitionService;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MakeGroupsCompetitionCommand implements Command
{
    protected CompetitionService $competitionService;
    protected $user;
    protected $request;
    public function __construct(CompetitionService $competitionService, Request $request)
    {
        $this->competitionService = $competitionService;
        $this->request            = $request;
    }


    public function execute($competition)
    {
        $this->user = Auth()->user();
        if ($competition->is_team || Competition::query()->whereKey($competition->id)->where('is_team', 1)->exists()) {
            app(\App\Services\Competition\TeamCompetitionDraw::class)->draw($this->user, $competition);
            return ['ok' => true, 'msg' => 'قرعه‌کشی تیمی انجام شد'];
        }


        /** @var Competition $competition */


        if(!$competition->canGrouping()){
            throw new Exception("مجاز به  گروه بندی نیست");
        }


        $this->invokeGrouping($competition);


        $competitionLog = Competition_logs::create([
            'competition_id' => $competition->id,
            'type'           => 1,
            'data'           => 'گروه بندی ها مشخص شد',
        ]);

        return [
            'ok'  => (bool)true,
            'msg' => ' با موفقیت گروه بندی  شد',
        ];
    }

    protected function fetchGroupCompetitionConditions($competition)
    {
        $groupCompetitionData = $this->competitionService->getDependencies()->getWinnerRulesManager()
            ->getGroupCompetitionData($competition);

        if (empty($groupCompetitionData)) {
            throw new Exception("شروط لازم برای گروه بندی تعریف نشده است ");
        }

        return $groupCompetitionData;
    }

    protected function fetchParticipants($competition)
    {
        $participants = $competition->participants()->with('participant')->orderBy('placement', 'ASC')->get();

        if (count($participants) <= 0) {
            throw new Exception("شرکت کننده ایی برای این مسابقه ثبت نشده  ");
        }

        return $participants;
    }


    /**
     * @param  Participant  $participants
     */

    protected function groupingOfParticipants(Competition $competition, Collection $participants, object $groupCompetitionConditions)
    {
        $groupsData      = $this->competitionService->getDependencies()->getGameOrganizer()->makeGroupsForGroupCompetition($competition, $groupCompetitionConditions, $participants);
        $groupingMatches = $this->competitionService->getDependencies()->getGameOrganizer()->makeMatchesForGroupingCompetition($groupsData);
        DB::transaction(function () use ($competition, $groupsData, $groupingMatches) {
            $competition->CompetitionGroups()->delete();
            $this->CreateGroupCompetition($competition->id, $groupsData, $groupingMatches);
        });
    }

    /**
     * @param  array  $groupsData
     * @param  Competition  $competition
     * @return void
     */
    protected function CreateGroupCompetition(int $competition_id, array $groupsData, array $groupingMatches): void
    {
        foreach ($groupsData as $groupName => $participants) {
            /** @var CompetitionGroup $CompetitionGroup */
            $CompetitionGroup = new CompetitionGroup([
                "group_name"     => $groupName,
                "competition_id" => $competition_id,
            ]);
            if ($CompetitionGroup->save()) {
                $CompetitionGroup->participants()->detach();
                foreach ($participants as $participant) {
                    $participantId = $participant["id"];
                    $userId        = $participant["participant_id"];
                    $CompetitionGroup->participants()->attach($participantId, ['user_id' => $userId]);
                }

                $groupMatches = $this->createMatchingGroupCompetition($groupingMatches[$groupName], $competition_id);
                $CompetitionGroup->matches()->delete();
                $CompetitionGroup->matches()->saveMany($groupMatches);
            }
        }
    }

    private function createMatchingGroupCompetition(array $createdGroupMatches, int $competition_id)
    {
        $groupMatches = [];
        foreach ($createdGroupMatches as $match) {
            $groupMatch                 = new GroupMatch();
            $groupMatch->competition_id = $competition_id;
            $groupMatch->host_id        = $match['host_id'];
            $groupMatch->guest_id       = $match['guest_id'];
            $groupMatches[]             = $groupMatch; // اضافه کردن بازی به آرایه
        }
        return  $groupMatches;
    }

    public function invokeGrouping(Competition $competition)
    {
        if ($competition->is_team || Competition::query()->whereKey($competition->id)->where('is_team', 1)->exists()) {
            throw new Exception('قرعه‌کشی تیمی فقط از مسیر اختصاصی مجاز است.');
        }
        $groupCompetitionConditions = $this->fetchGroupCompetitionConditions($competition);
        $participants               = $this->fetchParticipants($competition);
        $this->groupingOfParticipants($competition, $participants, $groupCompetitionConditions);
    }
}

<?php

namespace App\Competition\Strategies;

use App\Competition\abstracts\BaseCompetitionStrategy;
use App\Competition\CompetitionDependencies;
use App\Competition\Traits\Match\GroupRanking;
use App\Models\Competition\Competition;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class LeagueBaseCompetitionStrategy extends BaseCompetitionStrategy
{
    use GroupRanking;

    public function __construct(CompetitionDependencies $dependencies)
    {
        parent::__construct($dependencies);
    }



    public function renderView($params = [])
    {
        return view('frontend.dashboard.CompetitionsTypes.league-tournament', $params)->render();
    }

    public function renderMatchView($params = [])
    {
        /** @var Competition $competition */
        $competition = $params["competition"];

        $leagueWeeks = $competition->LeagueWeeks()->get();

        $participants = $this->getParticipantsRanks($competition);
        if (!empty($participants)) {
            $participants = $this->addParticipantData($competition, $participants);
        }

        $this->updateParticipantPlacement($participants);

        return   view('frontend.dashboard.CompetitionsTypes.Matches.LeagueMatches', [
            'competition'  => $competition,
            'participants' => $participants,
            'leagueWeeks'  => $leagueWeeks ?? [],
            'currentUser'  => Auth()->user(),
            'groupMatches' => $groups ?? [],
            'groups'       => $groups ?? [],
            'step'         => 1,
        ])->render();
    }

    protected function postStoreActions(Competition $competition, array $data, User $user)
    {
        $this->addWinnerRulesToCompetition($competition, $data);
    }

    protected function postUpdateActions(Competition $competition, array $data, User $user)
    {
        $this->addWinnerRulesToCompetition($competition, $data);
    }

    private function addWinnerRulesToCompetition($competition, $data)
    {
        $this->getDependencies()->getWinnerRulesManager()->addWinnerRulesToCompetition($competition, $data);
    }

    public function getParticipantsRanks($competition)
    {
        $winnerRulesJson = $this->getDependencies()->getWinnerRulesManager()->getWinnerRulesFromCompetition($competition);

        $winnerRulesArray = (array)$winnerRulesJson;
        asort($winnerRulesArray);
        $priority     = key($winnerRulesArray);
        $groupMatches = $competition->matches;
        return  $this->calculateGroupRankings($groupMatches, $priority);
    }

    private function updateParticipantPlacement(array $participants)
    {
        foreach ($participants as $key => $participant) {
            Participant::where(["id" => $participant["participant_id"]])->update(["placement" => $key + 1]);
        }
    }
    public function getRankedParticipantIds(Competition $competition): array
    {
        $ranked = $this->getParticipantsRanks($competition);
        $result = [];
        foreach ($ranked as $position => $entry) {
            $result[$entry['participant_id']] = $position + 1;
        }
        return $result;
    }

    public function renderResultTabView(Competition $competition, Collection $matches, $params = [])
    {
        // Returning the HTML content for the elimination matches view.
        return   view('frontend.layouts.Competition.LeagueInfo.ResultTab', [
            'competition' => $competition,
            'matches'     => $matches->groupBy("league_weeks_id") ?? [],
        ])->render();
    }
    public function renderRankingTabView(Competition $competition, Collection $matches, $params = [])
    {
        $participants = $this->getParticipantsRanks($competition);
        if (!empty($participants)) {
            $participants = $this->addParticipantData($competition, $participants);
            // Returning the HTML content for the elimination matches view.
            return   view('frontend.layouts.Competition.LeagueInfo.RankingTab', [
                'competition'  => $competition,
                'participants' => $participants,
            ])->render();

        }else{

            return $this->renderBaseRankingTabView($competition, $matches, $params);

        }


    }

    protected function addParticipantData(Competition $competition, $participants)
    {
        foreach ($participants as $key => $participant) {
            $participants[$key]["participant"] = $competition->participants()->where("id", $participant["participant_id"])->first();
        }
        return $participants;
    }
}

<?php

namespace App\View\Components;

use App\Competition\Traits\Match\GroupRanking;
use App\Models\Competition\Competition;
use App\Services\WinnerRulesManager;
use Illuminate\View\Component;

class TournamentAwardTab extends Component
{
    use GroupRanking;

    private Competition $competition;

    public $medals;
    public $awards;

    public function __construct(Competition $competition)
    {
        $this->competition = $competition;
        $this->awards      = collect([]);

        $rankedIds = $this->computeRankedParticipantIds();

        $this->medals = $this->competition->medals()->with('participant.participant')
            ->get()
            ->sortBy(function ($medal) use ($rankedIds) {
                return $rankedIds[$medal->participant_id] ?? PHP_INT_MAX;
            })
            ->values();

        $prizes       = $this->competition->prizes();
        $this->awards = (is_null($prizes) || empty(json_decode($prizes->value)))
            ? collect([])
            : collect(json_decode($prizes->value, true));
    }

    /**
     * Compute ranking using the exact same algorithm as LeagueBaseCompetitionStrategy::getParticipantsRanks.
     * Returns [participant_id => rank_position (0-based)] map.
     */
    private function computeRankedParticipantIds(): array
    {
        // Replicate LeagueBaseCompetitionStrategy::getParticipantsRanks exactly:
        // asort + key() on the raw rules — may return null when rules are empty,
        // which drives calculateGroupRankings into the goal_difference branch.
        $winnerRulesJson  = app(WinnerRulesManager::class)->getWinnerRulesFromCompetition($this->competition);
        $winnerRulesArray = (array) $winnerRulesJson;
        asort($winnerRulesArray);
        $priority = key($winnerRulesArray); // null when empty

        $ranked = $this->calculateGroupRankings($this->competition->matches, $priority);

        $result = [];
        foreach ($ranked as $position => $entry) {
            $result[$entry['participant_id']] = $position;
        }
        return $result;
    }

    public function render()
    {
        return view('components.tournament-award-tab');
    }
}

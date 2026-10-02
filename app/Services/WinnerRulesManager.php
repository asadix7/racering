<?php

namespace App\Services;

use App\Models\Competition\Competition;

class WinnerRulesManager
{
    public function addWinnerRulesToCompetition(Competition $competition, array $data)
    {
        if ($data['goal_difference'] ?? false) {
            $winner_rules = [
                "goal_difference"   => $data['goal_difference'],
                "face_to_face_game" => $data['face_to_face_game'],
            ];
            $competition->meta()->updateOrCreate(
                ['key' => 'winnerRules'],
                ['value' => collect($winner_rules)->toJson()]
            );
        }
    }


    public function getWinnerRulesFromCompetition(Competition $competition)
    {
        $winnerRules = $competition->meta()->firstWhere(['key' => 'winnerRules'])->value ?? '';
        if ($winnerRules) {
            return json_decode($winnerRules);
        }
        return [];
    }

    public function getWinnerPriorityRulesFromCompetition(Competition $competition)
    {
        $winnerRulesJson  = $this->getWinnerRulesFromCompetition($competition);
        $winnerRulesArray = (array)$winnerRulesJson;

        // Fallback: prefer face_to_face_game when no rules are set
        if (empty($winnerRulesArray)) {
            return 'face_to_face_game';
        }

        asort($winnerRulesArray);
        return key($winnerRulesArray);
    }


    public function getGroupCompetitionData($competition)
    {
        $groupCompetitionData = $competition->meta()->firstWhere(['key' => 'groupCompetitionData'])->value ?? '';

        if ($groupCompetitionData) {
            return json_decode($groupCompetitionData);
        }
        return [];
    }
}

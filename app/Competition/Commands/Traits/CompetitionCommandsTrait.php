<?php

namespace App\Competition\Commands\Traits;

trait CompetitionCommandsTrait
{
    public function getPlayer($participant_id, $competition)
    {
        $player = $competition->participants()->with('participant')->firstWhere(['id' => $participant_id]);
        if (is_null($player)) {
            abort(403);
        }
        return $player;
    }
}

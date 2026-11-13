<?php

namespace App\Models\Traits;

use App\Competition\CompetitionStrategyFactory;
use App\Enums\MatchStatus;
use App\Models\Competition\Competition;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Grouping\CompetitionGroup;
use App\Models\Competition\Grouping\GroupMatch;
use App\Models\Competition\Leauge\LeagueMatch;
use App\Models\Competition\Leauge\LeagueWeek;

trait CompetitionModelTrait
{
    public function matches()
    {
        return $this->getMatchRelation();
    }
    public function getMatchRelation()
    {
        switch ($this->WhatTypeOfMatchingIs()) {
            case CompetitionStrategyFactory::GroupingMatches:
                $matchesRelation = $this->CompetitionGroupMatches();
                break;
            case CompetitionStrategyFactory::LeagueMatches:
                $matchesRelation = $this->CompetitionLeagueMatches();
                break;
            default:
                $matchesRelation = $this->CompetitionEliminationMatches();
        }
        return $matchesRelation;
    }
    public function HasStepAble()
    {
        switch ($this->WhatTypeOfMatchingIs()) {
            case CompetitionStrategyFactory::GroupingMatches:
                return  false;
                break;
            case CompetitionStrategyFactory::LeagueMatches:
                return  false;
                break;
            default:
                return  true;
        }
    }
    public function CompetitionEliminationMatches()
    {
        return $this->hasMany(Matches::class, 'competition_id', 'id');
    }
    public function CompetitionGroupMatches()
    {
        return $this->hasMany(GroupMatch::class, "competition_id")->with("competitionGroup");
    }
    public function CompetitionLeagueMatches()
    {
        return $this->hasMany(LeagueMatch::class, "competition_id")->with("leagueWeeks");
    }
    public function CompetitionGroups()
    {
        return $this->hasMany(CompetitionGroup::class, "competition_id");
    }
    public function WhatTypeOfMatchingIs()
    {
        switch ($this->type) {
            case CompetitionStrategyFactory::LEAGUE_TYPE_NUMBER:
                $currentStepOfCompetition = CompetitionStrategyFactory::LeagueMatches;
                break;
            case CompetitionStrategyFactory::GROUP_TYPE_NUMBER:
                if ($this->step == CompetitionStrategyFactory::StartGroupingMatchesStep) {
                    $currentStepOfCompetition = CompetitionStrategyFactory::GroupingMatches;
                } else {
                    $currentStepOfCompetition = CompetitionStrategyFactory::EliminationMatches;
                }
                break;
            default:
                $currentStepOfCompetition = CompetitionStrategyFactory::EliminationMatches;
        }
        return $currentStepOfCompetition;
    }
    public function LeagueWeeks()
    {
        return  $this->hasOne(LeagueWeek::class);
    }
    public function isLeague()
    {
        return $this->type == CompetitionStrategyFactory::LEAGUE_TYPE_NUMBER;
    }
    public function isGrouping()
    {
        return $this->type == CompetitionStrategyFactory::GROUP_TYPE_NUMBER;
    }
    public function isElimination()
    {
        return $this->type == CompetitionStrategyFactory::ELIMINATION_TYPE_NUMBER;
    }
    public function canDrawing()
    {
        if(isAdmin()){
            return  true;
        }
        return  $this->canShuffle();

    }
    public function canGrouping()
    {
        if(isAdmin()){
            return  true;
        }


        // Start time passed but nothing was drawn yet: the competition started by itself, grouping is still possible
        if ($this->isNotEnded() && !$this->haveMatches()) {
            return true;
        }

        return  (
            $this->isNotEnded() && $this->isNotStarted()
        );
    }
    public function canShuffle()
    {

        if(isAdmin()){
            return  true;
        }

        // Start time passed but nothing was drawn yet: the competition started by itself, the draw is still possible
        if ($this->isNotEnded() && !$this->haveMatches()) {
            return true;
        }

        switch ($this->WhatTypeOfMatchingIs()) {
            case CompetitionStrategyFactory::LeagueMatches:
            case CompetitionStrategyFactory::GroupingMatches:
            default:
                return  $this->isNotStarted();

            case CompetitionStrategyFactory::EliminationMatches:
                   return $this->checkWhatTimeOfEliminationHas();
        }

    }
    public function checkWhatTimeOfEliminationHas()
    {
        if($this->type == CompetitionStrategyFactory::GROUP_TYPE_NUMBER ){
            if ($this->step == CompetitionStrategyFactory::FinishGroupingMatchesStep) {
                return !$this->HaveStartedOrFinishedMatches();
            }
        }
        return  $this->isNotStarted();

    }
    public function isNotStarted(): bool
    {
        return !$this->isStarted();
    }
    public function ShuffleActionType()
    {

        switch ($this->WhatTypeOfMatchingIs()) {
            case CompetitionStrategyFactory::EliminationMatches:
            default:
                $action_type = "shuffle";
                break;
            case CompetitionStrategyFactory::GroupingMatches:
                $action_type = "makeGroups";
                break;
            case CompetitionStrategyFactory::LeagueMatches:
                $action_type = "drawLeague";
                break;
        }

        return $action_type;
    }
    public function haveMatches()
    {
        switch ($this->WhatTypeOfMatchingIs()) {
            case CompetitionStrategyFactory::EliminationMatches:
            default:
               return $this->matches()->whereNotNull(['host_id', 'guest_id'])->exists() ;
            case CompetitionStrategyFactory::GroupingMatches:
                return $this->CompetitionGroupMatches()->whereNotNull(['host_id', 'guest_id'])->exists();
            case CompetitionStrategyFactory::LeagueMatches:
                return $this->CompetitionLeagueMatches()->whereNotNull(['host_id', 'guest_id'])->exists();
        }
    }


    /**
     *
     * @return bool | true when have any matches with Null end_at
     */
    private function haveMatchesDontHaveEndTime(): bool
    {
        switch ($this->WhatTypeOfMatchingIs()) {
            case CompetitionStrategyFactory::EliminationMatches:
            default:
                return $this->matches()->whereNull(['end_at'])->exists() ;
            case CompetitionStrategyFactory::GroupingMatches:
                return  $this->CompetitionGroups()->whereNull(['end_at'])->exists() ;
            case CompetitionStrategyFactory::LeagueMatches:
                return $this->LeagueWeeks()->whereNull(['end_at'])->exists();
        }

    }
    private function dontHaveMatchesWithEndResult()
    {
        return (
            $this->matches()->whereNull(['winner'])->exists()
        );
    }
    private function HaveStartedOrFinishedMatches()
    {
        return $this->matches()
            ->whereIn('status', MatchStatus::hasStartedOrFinished())
            ->exists();
    }
    public function currentStep(): int
    {
        if (
            in_array(
                $this->WhatTypeOfMatchingIs(),
                [
                    CompetitionStrategyFactory::LeagueMatches,
                    CompetitionStrategyFactory::GroupingMatches,
                ]
            )
        ) {
            return  Competition::FIRST_STEP;
        }
        $step = $this->matches()->max('step');
        if (is_null($step)) {
            $step = Competition::FIRST_STEP;
        }
        return $step;
    }
}

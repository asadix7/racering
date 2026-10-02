<?php

namespace App\Services;

use App\Competition\abstracts\BaseCompetitionStrategy;
use App\Competition\CompetitionDependencies;
use App\Competition\CompetitionStrategyFactory;
use App\Competition\Strategies\LeagueBaseCompetitionStrategy;
use App\Events\Competition\CompetitionSaved;
use App\Models\Competition\Competition;
use App\Models\User;
use App\Services\Vip\VIPService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use function Symfony\Component\Translation\t;

class CompetitionService
{
    public const ELIMINATION       = "elimination";
    public const GROUP             = "group";
    public const LEAGUE            = "league";
    public const ELIMINATION_TITLE = "مسابقات حذفی ";


    protected CompetitionDependencies $dependencies;
    protected VIPService $VIPService;


    public function __construct(CompetitionDependencies $dependencies, VIPService $VIPService)
    {
        $this->dependencies = $dependencies;
        $this->VIPService   = $VIPService;
    }

    /**
     * @return CompetitionDependencies
     */
    public function getDependencies(): CompetitionDependencies
    {
        return $this->dependencies;
    }

    public function getStrategy(string $tournamentType): BaseCompetitionStrategy
    {
        return CompetitionStrategyFactory::make($tournamentType);
    }


    public function competitionTypesToSlug($tournamentType)
    {
        return config('app.competitionTypes')[$tournamentType]["slug"];
    }

    public function retrieveCompetitionTypeName($tournamentType)
    {
        return config('app.competitionTypes')[$tournamentType]["name"];
    }


    public function generateExtraData($tournamentType, $params = [])
    {
        return  $this->getStrategy($tournamentType)->renderView($params);
    }

    public function generateMatchView($competition_type, $params = [])
    {
        return  $this->getStrategy($competition_type)->renderMatchView($params);
    }

    public function generateBracketTabView(Competition $competition,
                        BaseCompetitionStrategy $strategy, Collection $matches, $params = [] )
    {
        if (
            $strategy instanceof LeagueBaseCompetitionStrategy ||
            $competition->WhatTypeOfMatchingIs() == CompetitionStrategyFactory::GroupingMatches

        ) {
            return false;
        }
        return  $strategy->renderBracketView($competition, $matches, $params);
    }

    public function generateResultTabView(Competition $competition, BaseCompetitionStrategy $strategy, Collection $matches, $params = [])
    {
        return  $strategy->renderResultTabView($competition, $matches, $params);
    }

    public function generateRankingTabView(Competition $competition, BaseCompetitionStrategy $strategy, Collection $matches, $params = [])
    {
        return  $strategy->renderRankingTabView($competition, $matches, $params);
    }

    public function storeCompetition(array $data, User $user)
    {


        /** @var BaseCompetitionStrategy $strategy */

        $strategy = $this->getStrategy($this->competitionTypesToSlug($data['game_type']));

        DB::transaction(function () use ($data, $user, $strategy) {
            $strategy->storeProcess($data, $user);
        });

        $this->runEvent($strategy, $data, $user);

        if (isset($data['draft'])) {
            $this->removeDraft($data['draft']);
        }
        return $strategy->getCreateCompetition();
    }
    public function editCompetition(Request $request, Competition $competition, User $user)
    {

        /** @var BaseCompetitionStrategy $strategy */
        $strategy = $this->getStrategy($competition->typeSlug());

        /** @var User $creator */
        $creator = $competition->creator();

        DB::transaction(function () use ($request, $competition, $user, $strategy, $creator) {
            $strategy->updateProcess($competition, $request->all(), $creator);
        });




        return true;
    }

    public function updateStepOfCompetition(Competition $competition)
    {
        if ($competition->type == CompetitionStrategyFactory::GROUP_TYPE_NUMBER) {
            $competition->step = CompetitionStrategyFactory::FinishGroupingMatchesStep;
            $competition->save();
        }
        return true;
    }

    private function runEvent($strategy, $data, $user)
    {
        /** @var BaseCompetitionStrategy $strategy */

        if ($data['publish'] == 1) {
            CompetitionSaved::dispatch($strategy->getCreateCompetition(), $user);
        }
    }

    private function removeDraft($draftCompetitionId)
    {
        if ($draftCompetitionId) {
            Competition::where('id', '=', $draftCompetitionId)->delete();
        }
    }


    public function getCompetition($whereQuery)
    {
        $competition = Competition::firstWhere($whereQuery);
        if (is_null($competition) || $competition->publish != 1) {
            abort(404);
        }
        return $competition;
    }
    public function getAvailableTypes(): array
    {
        return $this->VIPService->getAvailableTypes();
    }
    public function getMaxCapacity(int $tournamentType): int
    {
        return  $this->VIPService->getCompetitionCapacity($tournamentType);
    }
    public function getMaxTotalAwards(): float
    {
        return  $this->VIPService->getMaxTotalAwards();
    }
    public function getMaxEntryPrice(): float
    {
        return  $this->VIPService->getMaxEntryPrice();
    }
    public function getAllowSentSMSToParticipants(): bool
    {
        return  $this->VIPService->allowSentSMSToParticipants();
    }

    public function canCreateMoreCompetitions(): bool
    {
        if (isAdmin()){
            return  true;
        }
        return  $this->VIPService->canCreateMoreCompetitions();
    }

    public function getMaxCompetitionsCanCreate(): int
    {
        return  $this->VIPService->getMaxCompetitionsCanCreate();
    }

    public function getSiteCommissionForCreateCompetition(): int
    {
        return  $this->VIPService->getSiteCommissionForCreateCompetition();
    }



}

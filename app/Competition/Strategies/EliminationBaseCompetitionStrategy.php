<?php

namespace App\Competition\Strategies;

use App\Competition\abstracts\BaseCompetitionStrategy;
use App\Competition\CompetitionDependencies;
use App\Competition\Interfaces\CompetitionBracketView;
use App\Models\Competition\Competition;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;

class EliminationBaseCompetitionStrategy extends BaseCompetitionStrategy implements CompetitionBracketView
{
    public function __construct(CompetitionDependencies $dependencies)
    {
        parent::__construct($dependencies);
    }


    public function renderView($params = [])
    {
        return view('frontend.dashboard.CompetitionsTypes.elimination-tournament', $params)->render();
    }

    public function renderMatchView($params = [])
    {
        $competition = $params["competition"];

        /** @var Competition $competition */
        $matches = $competition->matches()->orderByRaw('ISNULL(end_at), created_at ASC')
            ->get()
            ->groupBy("step");


        $eliminationMatchesDeadLine = $competition->eliminationMatchesDeadLine()
                ->groupBy('step')->get()->mapWithKeys(function ($item){
                    return [
                        $item->step => $item->end_at
                    ];
            })->toArray();

        return view('frontend.dashboard.CompetitionsTypes.Matches.EliminationMatches', [
            'competition' => $competition,
            'eliminationMatchesDeadLine' => $eliminationMatchesDeadLine,
            'matchesList'  => $matches,
        ])->render();

    }


    public function renderBracketView(Competition $competition, Collection $matches, $params = [])
    {

        // Returning the HTML content for the elimination matches view.
        return   view('frontend.layouts.Competition.EliminationInfo.BracketTab', [
            'competition' => $competition,
            'matches'     => $matches,
        ])->render();
    }

    public function renderResultTabView(Competition $competition, Collection $matches, $params = [])
    {
        // Returning the HTML content for the elimination matches view.
        return view('frontend.layouts.Competition.EliminationInfo.ResultTab', [
            'competition' => $competition,
            'matches'     => $matches,
        ])->render();
    }

    public function renderRankingTabView(Competition $competition, Collection $matches, $params = [])
    {
       return $this->renderBaseRankingTabView($competition, $matches, $params);
    }
}

<?php

namespace App\Competition\Commands;

use App\Competition\Interfaces\Command;
use App\Models\Competition\Competition;
use Exception;
use Illuminate\Http\Request;

class ShowMatchesCompetitionCommand implements Command
{
    protected $user;
    protected $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }



    public function execute($competition)
    {
        $this->user = Auth()->user();

        $this->validate($competition);

        $weekID  = (int)  $this->request->id ?? 0;
        $matches = $this->fetchMatches($competition, $weekID);


        return [
            'ok'   => (bool)true,
            'html' => $matches,
            'msg'  => 'نمایش بازی های هفته',
        ];
    }
    protected function validate(Competition $competition)
    {
        return true;

        if (!$competition->isLeague()
            || !$competition->canDrawing()) {
            throw new Exception("مجوز این کار رو ندارید");
        }
    }

    private function fetchMatches(Competition $competition, int $weekID)
    {
        // Returning the HTML content for the elimination matches view.
        $nextStep = view('frontend.dashboard.CompetitionsTypes.Matches.LeagueMatchItems', [
            'weekName'    => $weekID,
            'competition' => $competition,
            'matches'     => $competition->matches()->where(["league_weeks_id" => $weekID])->get(),
        ])->render();


        return $nextStep;
    }
}

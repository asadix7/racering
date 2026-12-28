<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Services\Competition\PublicTeamSportingRead;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class TeamRankingsController extends Controller
{
    public function index(Request $request, PublicTeamSportingRead $read): Response
    {
        abort_unless(config('teams.public_enabled'),404);
        $games = Game::query()->where('teams_enabled',true)->where('publish',1)->orderBy('name')->orderBy('id')->get(['id','name','faName']);
        $game = $request->query('game',(string) ($games->first()?->id ?? ''));
        abort_unless(is_string($game) && ($game === '' || preg_match('/\A[1-9][0-9]{0,18}\z/D',$game)),404);
        abort_unless($game === '' || $games->contains(fn (Game $item)=>(string) $item->id === $game),404);
        $rows = $game === '' ? null : $read->leaderboard((int) $game);
        $pageFragment = $request->header('X-Public-Page') === '1';
        $fragment = !$pageFragment && $request->header('X-Async-Fragment') === '1';
        return response()->view($fragment ? 'modern.teams.rankings.results' : 'modern.teams.rankings.index',compact('games','game','rows'))
            ->header('Cache-Control','private, no-store')->header('Vary','X-Async-Fragment, X-Public-Page')->header('X-Public-Page',$pageFragment ? '1' : '0')
            ->header('X-Async-Fragment',$fragment ? '1' : '0');
    }
}

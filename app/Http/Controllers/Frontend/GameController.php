<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Game;

class GameController extends Controller
{
    public function single($slug)
    {
        $game = Game::where('publish', '1')->firstWhere('slug', $slug);
        if (is_null($game)) {
            abort(404);
        }


        visits($game)->seconds(60)->increment();

        $competitions = $game->competitions()->where(['publish' => '1', 'is_public' => '1'])->latest()->take(4)->get();
        $players      = $game->players()->take(5)->get();
        $posts        = $game->relatedPosts()->latest()->take(4)->get();

        return view('frontend.single-game', [
            'game'         => $game,
            'competitions' => $competitions,
            'players'      => $players,
            'posts'        => $posts,
        ]);
    }
    public function players($slug)
    {
        $game = Game::where('publish', '1')->firstWhere('slug', $slug);
        if (is_null($game)) {
            abort(404);
        }

        $players = $game->players()->paginate(15);
        if (count($players) === 0) {
            abort(404);
        }

        return view('frontend.single-game-players', [
            'game'    => $game,
            'players' => $players,
        ]);
    }
}

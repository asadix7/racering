<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Medal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserProfileController extends Controller
{
    public function show(string $username, Request $request)
    {
        $user = User::where('username', $username)->first();

        if (is_null($user) || $user->inactive) {
            return redirect('/')->with('error', 'حساب کاربری این کاربر غیرفعال است.');
        }

        if (auth()->check() && $request->user()->iAmInHisBlockList($user->id)) {
            return redirect()->route('dashboard')->with('error', 'شما توسط این کاربر بلاک شده‌اید.');
        }

        $isFollowing = auth()->check() && $user->isFollower(auth()->id());
        $hasRequested = auth()->check() && !$isFollowing && $user->hasPendingFollowRequestFrom(auth()->id());
        $isBlocked   = auth()->check() && auth()->user()->isOnYourBlockList($user->id);

        // Private profile check
        $isPrivate = false;
        if (!auth()->check()) {
            $isPrivate = true;
        } elseif (auth()->id() !== $user->id) {
            if (isset($user->profile_visibility) && $user->profile_visibility === \App\Models\User::PRIVATE_PROFILE && !$isFollowing) {
                $isPrivate = true;
            }
        }

        // Winning medals
        $medalIds = User::join('participants', function ($join) {
                $join->on('users.id', '=', 'participants.participant_id')
                    ->where('participants.participant_type', '=', 'User');
            })
            ->join('medals', function ($join) {
                $join->on('medals.participant_id', '=', 'participants.id')
                    ->where('medals.type', '=', 'winner');
            })
            ->where('users.id', $user->id)
            ->select('medals.id')
            ->pluck('medals.id');

        $awards = Medal::whereIn('id', $medalIds)
            ->with('participant.participant', 'participant.competition')
            ->paginate(6);

        $favoriteGames = $user->profileGames()->with('console')->get();

        // Attach the first unique game image for each platform
        $consoleIds = $favoriteGames->pluck('console_id')->filter();
        if ($consoleIds->isNotEmpty()) {
            $gamesPerConsole = \App\Models\Game::join('consolables', function ($j) {
                $j->on('games.id', '=', 'consolables.consolable_id')
                  ->where('consolables.consolable_type', 'Game');
            })->whereIn('consolables.console_id', $consoleIds)
              ->select('games.id', 'games.name', 'games.slug', 'games.gamePictures', 'consolables.console_id as pivot_console_id')
              ->get()
              ->groupBy('pivot_console_id')
              ->map(fn($g) => $g->first());

            $usedGameIds = collect();
            $favoriteGames->each(function ($fg) use ($gamesPerConsole, &$usedGameIds) {
                $game = $gamesPerConsole->get($fg->console_id);
                if ($game && !$usedGameIds->contains($game->id)) {
                    $fg->firstGame = $game;
                    $usedGameIds->push($game->id);
                } else {
                    $fg->firstGame = null;
                }
            });
        }

        // Competitions the user has participated in
        $userCompetitions = $user->participations()
            ->with('competition')
            ->latest()
            ->paginate(4);

        // Posts / tweets
        $blockedRelationIds = auth()->check() ? $request->user()->getBlockedRelationIds() : collect();
        $posts = $user->tweets()
            ->where('publish', 1)
            ->whereNull('parent_id')
            ->whereNotIn('from_id', $blockedRelationIds)
            ->with('user')
//            ->withCount('views')
            ->latest()
            ->paginate(5);

        // Left sidebar data
        $viewerUser = auth()->user();
        $myCompetitions = $viewerUser
            ? $viewerUser->competitions()->latest()->take(4)->get()
            : collect();

        $suggestedUsers = User::where('id', '!=', $user->id)
            ->when(auth()->check(), fn($q) => $q->where('id', '!=', auth()->id()))
            ->inRandomOrder()
            ->take(5)
            ->get();

        $players = User::where('type', '<>', '0')
            ->orderByDesc('rank')
            ->take(6)
            ->get();

        return view('frontend.dashboard.user-profile', [
            'user'             => $user,
            'isFollowing'      => $isFollowing,
            'hasRequested'     => $hasRequested,
            'isBlocked'        => $isBlocked,
            'isPrivate'        => $isPrivate,
            'awards'           => $awards,
            'favoriteGames'    => $favoriteGames,
            'userCompetitions' => $userCompetitions,
            'posts'            => $posts,
            'myCompetitions'   => $myCompetitions,
            'suggestedUsers'   => $suggestedUsers,
            'players'          => $players,
        ]);
    }
}

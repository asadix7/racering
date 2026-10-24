<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Post-registration onboarding: pick favorite games → follow top players → done.
 * Selected games live in user meta (`favorite_games`, JSON array of game ids).
 */
class OnboardingController extends Controller
{
    private const META_KEY = 'favorite_games';
    private const GAMES_VISIBLE = 16;
    private const PLAYERS_LIMIT = 12;

    public function start()
    {
        return redirect()->route('onboarding.games');
    }

    public function games(Request $request)
    {
        return view('frontend.onboarding.games', [
            'games'    => Game::query()->where('publish', 1)->orderBy('id')->get(),
            'visible'  => self::GAMES_VISIBLE,
            'selected' => $this->selectedGameIds($request->user()),
            // Opened from the profile to edit favorites later, outside the onboarding flow
            'fromProfile' => $request->query('from') === 'profile',
        ]);
    }

    public function storeGames(Request $request)
    {
        $data = $request->validate([
            'games'   => ['nullable', 'array'],
            'games.*' => ['integer', 'exists:games,id'],
        ]);

        $this->saveSelectedGameIds($request->user(), $data['games'] ?? []);

        if ($request->input('from') === 'profile') {
            return redirect()->route('dashboard.user.profile', $request->user()->username)
                ->with('success', 'بازی‌های محبوب ذخیره شد.');
        }

        return redirect()->route('onboarding.players');
    }

    public function players(Request $request)
    {
        $user = $request->user();
        $gameIds = $this->selectedGameIds($user);
        $followingIds = $this->followingIds($user);

        // Players who competed in the chosen games first, then top-ranked users to fill the grid.
        $participants = $gameIds
            ? Participant::query()
                ->where('participant_type', User::class)
                ->whereHas('competition', fn ($q) => $q->whereIn('game_id', $gameIds))
                ->with('competition')
                ->get()
                ->groupBy('participant_id')
            : collect();

        $candidates = User::query()
            ->where('id', '!=', $user->id)
            ->where('type', '<>', '0')
            ->whereNotIn('id', $followingIds)
            ->whereIn('id', $participants->keys())
            ->orderByDesc('rank')
            ->take(self::PLAYERS_LIMIT)
            ->get();

        if ($candidates->count() < self::PLAYERS_LIMIT) {
            $filler = User::query()
                ->where('id', '!=', $user->id)
                ->where('type', '<>', '0')
                ->whereNotIn('id', array_merge($followingIds, $candidates->pluck('id')->all()))
                ->orderByDesc('rank')
                ->take(self::PLAYERS_LIMIT - $candidates->count())
                ->get();
            $candidates = $candidates->concat($filler);
        }

        $gameNames = Game::whereIn('id', $gameIds)->pluck('name', 'id');
        $primaryGames = $candidates->mapWithKeys(function ($candidate) use ($participants, $gameNames) {
            $gameId = optional($participants->get($candidate->id, collect())->first()?->competition)->game_id;
            return [$candidate->id => $gameNames[$gameId] ?? null];
        });

        $rankToPosition = User::where('type', '<>', '0')->orderByDesc('rank')->distinct()->pluck('rank')
            ->values()->mapWithKeys(fn ($rank, $index) => [$rank => $index + 1]);

        return view('frontend.onboarding.players', [
            'players'      => $candidates,
            'primaryGames' => $primaryGames,
            'placements'   => $candidates->mapWithKeys(fn ($c) => [$c->id => $rankToPosition->get($c->rank)]),
        ]);
    }

    public function done(Request $request)
    {
        $user = $request->user();
        $gameIds = $this->selectedGameIds($user);

        $followed = User::whereIn('id', array_slice($this->followingIds($user), -6))->get();

        return view('frontend.onboarding.done', [
            'games'    => Game::whereIn('id', $gameIds)->take(4)->get(),
            'followed' => $followed,
        ]);
    }

    private function selectedGameIds(User $user): array
    {
        return $user->favoriteGameIds();
    }

    private function saveSelectedGameIds(User $user, array $ids): void
    {
        $meta = $user->meta()->firstOrNew(['key' => self::META_KEY]);
        $meta->value = json_encode(array_values(array_map('intval', $ids)));
        $meta->save();
    }

    /** Ids of users this user follows (liked() = actions made by the user), oldest first. */
    private function followingIds(User $user): array
    {
        return $user->liked()
            ->where(['action' => 'follow', 'likeable_type' => 'User'])
            ->orderBy('id')
            ->pluck('likeable_id')
            ->all();
    }
}

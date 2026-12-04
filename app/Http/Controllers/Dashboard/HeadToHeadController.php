<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Medal;
use App\Models\Options;
use App\Models\User;
use App\Services\HeadToHeadResults;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class HeadToHeadController extends Controller
{
    private function visiblePlayers(User $viewer): Builder
    {
        return User::query()->where('inactive', 0)->where('type', '<>', 0)->whereNotIn('id', $viewer->getBlockedRelationIds())
            ->when(!$viewer->isSuperAdmin(), function ($query) use ($viewer) {
                $query->where(function ($profiles) use ($viewer) {
                    $profiles->where('id', $viewer->id)->orWhereNull('profile_visibility')
                        ->orWhere('profile_visibility', '<>', User::PRIVATE_PROFILE)
                        ->orWhereHas('likes', fn ($likes) => $likes->where('action', 'follow')->where('user_id', $viewer->id));
                });
            });
    }

    public function search(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:100']);
        $term = trim($request->input('q', ''));
        // Like the invite search: nothing is listed until a username is typed.
        if (mb_strlen($term) < 2) {
            return [];
        }
        return $this->visiblePlayers($request->user())
            ->where('username', 'like', '%' . addcslashes($term, '%_\\') . '%')
            ->orderBy('username')->limit(10)->get(['id', 'displayName', 'username'])
            ->map(fn ($user) => ['id' => $user->id, 'label' => $user->displayName() . ' (@' . $user->username . ')']);
    }

    /**
     * Skill stars (1-5) from the player's best game rank against the admin-defined "levels" option:
     * professional and above get all five, lower levels get fewer.
     */
    private function levelStars(User $player, array $levels): int
    {
        $best = (float) $player->meta()->where('key', 'LIKE', 'Game_Rank_%')->pluck('value')->map(fn ($v) => (float) $v)->max();
        $thresholds = collect($levels)->sortDesc()->values();
        $position = $thresholds->search(fn ($min) => $best >= $min);
        if ($position === false || $thresholds->count() < 2) {
            return 1;
        }
        // position 0/1 = top two levels (champion, professional) -> 5 stars; then 4, 3, 2...
        return max(1, 5 - max(0, $position - 1));
    }

    public function show(Request $request, HeadToHeadResults $results)
    {
        $request->validate(['players' => 'sometimes|array|max:3', 'players.*' => 'nullable|integer|min:1|distinct']);
        $ids = collect($request->input('players', [$request->user()->id]))->filter()->values();
        $users = $this->visiblePlayers($request->user())->with('city', 'country', 'province')->whereIn('id', $ids)->get()->keyBy('id');
        $players = $ids->map(fn ($id) => $users->get($id))->filter()->values();

        [$stats, $pairs] = $results->forPlayers($players->pluck('id')->all());
        $levels = json_decode(optional(Options::firstWhere('key', 'levels'))->value ?? '[]', true) ?: [];
        $cards = $players->map(function (User $player) use ($levels) {
            $awards = Medal::where('type', 'winner')
                ->whereIn('participant_id', $player->participations()->select('id'))
                ->with('competition.gameAw')->orderByDesc('created_at')->get();
            $leaders = User::where('inactive', 0)->where('type', '<>', '0')
                ->whereRaw('CAST(`rank` AS SIGNED) > ?', [(int) $player->rank]);
            // Rank 0 means no ranking points yet: showing "#7" for the ~90 players tied at 0 would be misleading.
            $ranked = $player->type != 0 && (int) $player->rank > 0;
            return [
                'id' => $player->id, 'name' => $player->displayName(), 'username' => $player->username,
                'avatar' => $player->avatar('original'), 'city' => $player->city->name ?? null,
                'country' => $player->country->name ?? null, 'country_code' => strtoupper($player->country->code ?? ''), 'age' => $player->userAge() ?: null,
                'followers' => $player->countFollowers(), 'bio' => $player->biography(),
                'verified' => (bool) $player->tickType(), 'rating' => $levels ? $this->levelStars($player, $levels) : null,
                'titles' => $awards->where('placement', 1)->count(),
                'awards' => $awards->filter(fn ($medal) => $medal->competition && in_array((int) $medal->placement, [1, 2, 3], true))->map(fn ($medal) => [
                    'place' => (int) $medal->placement,
                    'title' => $medal->competition->title,
                    'url' => $medal->competition->url(),
                    'thumbnail' => $medal->competition->thumbnail(),
                    'game' => optional($medal->competition->gameAw)->name('fa'),
                    'participants' => $medal->competition->filledCapacity(),
                ])->values(),
                'ranks' => [
                    $ranked ? 1 + (clone $leaders)->count() : null,
                    $ranked && $player->country_id ? 1 + (clone $leaders)->where('country_id', $player->country_id)->count() : null,
                    $ranked && $player->province_id ? 1 + (clone $leaders)->where('province_id', $player->province_id)->count() : null,
                ],
            ];
        });
        return view('frontend.dashboard.head-to-head.index', compact('cards', 'stats', 'pairs'));
    }
}

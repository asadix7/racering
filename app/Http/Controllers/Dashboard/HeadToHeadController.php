<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Medal;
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
        return $this->visiblePlayers($request->user())
            ->when($term !== '', fn ($users) => $users->where(fn ($q) => $q
                ->where('username', 'like', "%{$term}%")->orWhere('displayName', 'like', "%{$term}%")))
            ->orderBy('username')->limit(30)->get(['id', 'displayName', 'username'])
            ->map(fn ($user) => ['id' => $user->id, 'label' => $user->displayName() . ' (@' . $user->username . ')']);
    }

    public function show(Request $request, HeadToHeadResults $results)
    {
        $request->validate(['players' => 'sometimes|array|max:3', 'players.*' => 'nullable|integer|min:1|distinct']);
        $ids = collect($request->input('players', [$request->user()->id]))->filter()->values();
        $users = $this->visiblePlayers($request->user())->with('city', 'country')->whereIn('id', $ids)->get()->keyBy('id');
        $players = $ids->map(fn ($id) => $users->get($id))->filter()->values();

        [$stats, $pairs] = $results->forPlayers($players->pluck('id')->all());
        $cards = $players->map(function (User $player) {
            $awards = Medal::where('type', 'winner')
                ->whereIn('participant_id', $player->participations()->select('id'))
                ->with('competition:id,title')->orderByDesc('created_at')->get();
            $leaders = User::where('inactive', 0)->where('type', '<>', '0')
                ->whereRaw('CAST(`rank` AS SIGNED) > ?', [(int) $player->rank]);
            $ranked = $player->type != 0 && $player->rank !== null;
            return [
                'id' => $player->id, 'name' => $player->displayName(), 'username' => $player->username,
                'avatar' => $player->avatar('original'), 'city' => $player->city->name ?? null,
                'country' => $player->country->name ?? null, 'age' => $player->userAge() ?: null,
                'followers' => $player->countFollowers(), 'bio' => $player->biography(),
                'verified' => (bool) $player->tickType(), 'rating' => $player->rateAverage() ?: null,
                'titles' => $awards->where('placement', 1)->count(),
                'awards' => $awards->map(fn ($medal) => [
                    'title' => $medal->competition->title ?? 'افتخار', 'place' => $medal->placement,
                ])->values(),
                'ranks' => [
                    $ranked ? 1 + (clone $leaders)->count() : null,
                    $ranked && $player->country_id ? 1 + $leaders->where('country_id', $player->country_id)->count() : null,
                ],
            ];
        });
        return view('frontend.dashboard.head-to-head.index', compact('cards', 'stats', 'pairs'));
    }
}

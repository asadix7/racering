<?php

namespace App\Services\Team;

use App\Models\Game;
use App\Models\Like;
use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Team follow contract on the existing polymorphic store, independent of membership. */
final class TeamFollowService
{
    /** A bounded read for already-authorized public teams; no follower identities returned. */
    public function states(iterable $teams, ?User $viewer = null): array
    {
        $states = [];
        foreach ($teams as $team) {
            $states[$team->getKey()] = ['following' => false, 'count' => 0];
        }
        if ($states === [] || !config('teams.public_enabled')) {
            return $states;
        }

        // Recheck the public boundary, even for direct callers of the service.
        $visible = Team::query()->publiclyVisible()->whereKey(array_keys($states))->select('teams.id');
        $rows = Like::query()->where('likeable_type', (new Team())->getMorphClass())
            ->where('action', Like::FOLLOW)->whereIn('likeable_id', $visible)
            ->selectRaw('likeable_id, COUNT(DISTINCT user_id) AS follower_count')
            ->groupBy('likeable_id')->get();
        foreach ($rows as $row) {
            $states[$row->likeable_id]['count'] = (int) $row->getAttribute('follower_count');
        }
        if ($viewer && $viewer->exists && !$viewer->trashed() && !$viewer->inactive && !$viewer->isFullyBlocked()) {
            $followed = $viewer->liked()->where('likeable_type', (new Team())->getMorphClass())
                ->where('action', Like::FOLLOW)->whereIn('likeable_id', clone $visible)
                ->distinct()->pluck('likeable_id');
            foreach ($followed as $id) {
                $states[$id]['following'] = true;
            }
        }

        return $states;
    }

    /** A query for future paginated followed-team pages, with public visibility reapplied. */
    public function followedTeams(User $viewer): Builder
    {
        if (!$viewer->exists || $viewer->trashed() || $viewer->inactive || $viewer->isFullyBlocked()) {
            throw new AuthorizationException();
        }
        abort_unless(config('teams.public_enabled'), 404);

        return Team::query()->publiclyVisible()->whereIn('teams.id', $viewer->liked()
            ->where('likeable_type', (new Team())->getMorphClass())
            ->where('action', Like::FOLLOW)->select('likeable_id'));
    }

    /** Explicit desired state; replay cannot invert a successful follow. */
    public function set(User $actor, string $publicId, bool $following): array
    {
        abort_unless(config('teams.public_enabled'), 404);
        if (!$actor->exists) {
            throw new AuthorizationException();
        }
        $candidate = Team::query()->publiclyVisible()->where('public_id', $publicId)->firstOrFail(['id', 'game_id']);

        return DB::transaction(function () use ($actor, $candidate, $following): array {
            // Same game -> user -> team lock order as membership/lifecycle operations.
            $game = Game::query()->lockForUpdate()->findOrFail($candidate->game_id);
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($actor)->authorize('accessDashboard', Team::class);
            $team = Team::query()->lockForUpdate()->findOrFail($candidate->id);
            abort_unless(config('teams.public_enabled') && $team->isActive()
                && (int) $team->game_id === (int) $game->id && $game->teams_enabled && $game->publish, 404);

            // The locked actor serializes every Team-follow write from this service.
            // Legacy toggle/unfollow endpoints do not accept the Team morph alias.
            $query = $team->likes()->where('action', Like::FOLLOW)->where('user_id', $actor->id);
            $existing = $query->lockForUpdate()->get(['id']);
            $changed = false;
            if ($following && $existing->isEmpty()) {
                $team->likes()->create(['action' => Like::FOLLOW, 'user_id' => $actor->id]);
                $changed = true;
            } elseif (!$following && $existing->isNotEmpty()) {
                $query->delete();
                $changed = true;
            }
            if ($changed) {
                app(TeamRealtime::class)->publicChanged($team);
                app(TeamRealtime::class)->usersChanged([(int) $actor->id]);
            }

            return [
                'following' => $following,
                'count' => $team->likes()->where('action', Like::FOLLOW)->distinct()->count('user_id'),
            ];
        }, 3);
    }
}

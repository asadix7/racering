<?php

namespace App\Services\Team;

use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class TeamService
{
    public function __construct(private TeamSettings $settings)
    {
    }

    /**
     * Internal self-enrollment creation path. A different first member must
     * explicitly accept an invitation in the membership phase.
     */
    public function create(User $actor, Game $game, array $attributes): Team
    {
        if (!$actor->exists) {
            throw new AuthorizationException();
        }
        if (!$game->exists) {
            throw ValidationException::withMessages(['game' => 'A persisted game is required.']);
        }

        $data = $this->validate($attributes, true);

        return DB::transaction(function () use ($actor, $game, $data): Team {
            // Lock order matches settings writes: defaults, game, user, team.
            $context = $this->settings->lockGameAndSettings($game);
            $game = $context['game'];
            $limits = $context['settings'];
            $actor = User::query()->lockForUpdate()->findOrFail($actor->getKey());

            Gate::forUser($actor)->authorize('create', Team::class);
            if (!$game->teams_enabled || !$game->publish) {
                throw ValidationException::withMessages(['game' => 'Teams are unavailable for this game.']);
            }

            // Check the quota-th original creation using a locking current read.
            // Unlike an aggregate or snapshot read, this also sees committed
            // creations when called inside an existing transaction.
            $quotaReached = Team::query()->where('creator_id', $actor->getKey())
                ->where('game_id', $game->getKey())
                ->orderBy('id')
                ->offset($limits['max_teams_created'] - 1)
                ->lockForUpdate()
                ->first(['id']) !== null;

            if ($quotaReached) {
                throw ValidationException::withMessages(['game' => 'Team creation limit reached.']);
            }

            if (DB::table('team_memberships')->where('user_id', $actor->getKey())
                ->where('game_id', $game->getKey())->lockForUpdate()->first(['id'])) {
                throw ValidationException::withMessages(['membership' => 'You already belong to a team in this game.']);
            }

            if ($limits['max_members'] < 1) {
                throw ValidationException::withMessages(['membership' => 'Team capacity is unavailable.']);
            }

            $team = new Team($data);
            $team->forceFill([
                'creator_id' => $actor->getKey(),
                'owner_id' => $actor->getKey(),
                'game_id' => $game->getKey(),
            ]);
            $team->save();

            // The unique user/game key and composite team/game FK enforce the
            // invariant even if two independent requests reach the database.
            $team->members()->attach($actor->getKey(), ['game_id' => $game->getKey()]);
            DB::table('team_membership_events')->insert([
                'team_id' => $team->getKey(), 'user_id' => $actor->getKey(),
                'actor_id' => $actor->getKey(), 'event' => 'joined', 'created_at' => now(),
            ]);

            return $team;
        }, 3);
    }

    /** Basic owner-only management remains available after Pro expiry. */
    public function update(User $actor, Team $team, array $attributes): Team
    {
        if (!$actor->exists) {
            throw new AuthorizationException();
        }

        return DB::transaction(function () use ($actor, $team, $attributes): Team {
            $actor = User::query()->lockForUpdate()->findOrFail($actor->getKey());
            $team = Team::query()->lockForUpdate()->findOrFail($team->getKey());
            Gate::forUser($actor)->authorize('update', $team);

            $team->fill($this->validate($attributes, false));
            if ($team->isDirty()) {
                $team->save();
            }

            return $team;
        }, 3);
    }

    private function validate(array $attributes, bool $creating): array
    {
        if (array_diff(array_keys($attributes), ['name', 'description'])) {
            throw ValidationException::withMessages(['team' => 'Unknown team attribute.']);
        }

        foreach (['name', 'description'] as $field) {
            if (isset($attributes[$field]) && is_string($attributes[$field])) {
                $attributes[$field] = trim($attributes[$field]);
            }
        }
        if (($attributes['description'] ?? null) === '') {
            $attributes['description'] = null;
        }

        return Validator::make($attributes, [
            'name' => [$creating ? 'required' : 'sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ])->validate();
    }
}

<?php

namespace App\Services\Team;

use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TeamGameMembershipSettings
{
    public function __construct(private TeamSettings $settings, private TeamMembershipConditions $conditions)
    {
    }

    public function replace(User $actor, Game $game, array $conditions): void
    {
        Gate::forUser($actor)->authorize('manageSettings', Team::class);
        $after = $this->conditions->normalize($conditions);

        DB::transaction(function () use ($actor, $game, $after): void {
            $game = $this->settings->lockGameAndSettings($game)['game'];
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($actor)->authorize('manageSettings', Team::class);
            $before = $this->conditions->decode($game->team_membership_conditions);
            if ($before == $after) {
                return;
            }
            $game->forceFill(['team_membership_conditions' => $after === [] ? null : json_encode($after, JSON_THROW_ON_ERROR)])->save();
            DB::table('team_setting_revisions')->insert([
                'scope' => 'teams.membership.game.'.$game->id,
                'actor_id' => $actor->id,
                'old_values' => json_encode($before, JSON_THROW_ON_ERROR),
                'new_values' => json_encode($after, JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
        }, 3);
    }
}

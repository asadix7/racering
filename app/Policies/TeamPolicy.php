<?php

namespace App\Policies;

use App\Enums\TeamCaptainPermission;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\Finance\TeamMembershipValidity;
use Illuminate\Support\Facades\DB;

class TeamPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->trashed() || $user->inactive || $user->isFullyBlocked()) {
            return false;
        }

        return null;
    }

    public function manageSettings(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->exists && $user->isVIP();
    }

    public function view(User $user, Team $team): bool
    {
        return $user->isSuperAdmin() || $this->owns($user, $team)
            || $this->captainMembership($user, $team) !== null;
    }

    // Personal dashboard access does not inherit administrative read privileges.
    public function viewDashboard(User $user, Team $team): bool
    {
        return $this->owns($user, $team) || DB::table('team_memberships')
            ->where('team_id', $team->id)->where('user_id', $user->id)->exists();
    }

    public function accessDashboard(User $user): bool
    {
        return $user->exists;
    }

    public function update(User $user, Team $team): bool
    {
        return $team->isActive() && $this->owns($user, $team);
    }

    public function manageCaptains(User $user, Team $team): bool
    {
        return $team->isActive() && $this->owns($user, $team);
    }

    public function transferOwnership(User $user, Team $team): bool
    {
        return $team->isActive() && $this->owns($user, $team);
    }

    /**
     * Capability lookup for future domain services; does not activate the
     * underlying operations. Owner-only and financial powers are not in the enum.
     */
    public function hasCaptainCapability(User $user, Team $team, TeamCaptainPermission $permission): bool
    {
        if (!$team->isActive()) {
            return false;
        }
        if ($this->owns($user, $team)) {
            return true;
        }

        $membership = $this->captainMembership($user, $team);
        if ($membership === null || $membership->captain_permissions === null) {
            return false;
        }

        $permissions = json_decode($membership->captain_permissions, true);

        return is_array($permissions) && in_array($permission->value, $permissions, true);
    }

    public function publishContent(User $user, Team $team): bool
    {
        if (!$team->isActive()) {
            return false;
        }
        if ($this->owns($user, $team)) {
            return true;
        }
        $member = DB::table('team_memberships')->where('team_id', $team->id)->where('user_id', $user->id)
            ->first(['captain_priority', 'may_publish']);
        if (!$member || !app(TeamMembershipValidity::class)->permits($team, (int) $user->id)) {
            return false;
        }

        return $member->captain_priority !== null
            ? $this->hasCaptainCapability($user, $team, TeamCaptainPermission::PublishContent)
            : (bool) $member->may_publish;
    }

    public function manageLifecycle(User $user, Team $team): bool
    {
        return $user->isSuperAdmin();
    }

    public function dissolve(User $user, Team $team): bool
    {
        return $user->isSuperAdmin() || $this->owns($user, $team);
    }

    private function captainMembership(User $user, Team $team): ?object
    {
        if (!$user->exists || !$team->exists) {
            return null;
        }

        if (!app(TeamMembershipValidity::class)->permits($team, (int) $user->id)) {
            return null;
        }

        return DB::table('team_memberships')->where('team_id', $team->getKey())
            ->where('user_id', $user->getKey())->whereBetween('captain_priority', [1, 3])
            ->first(['captain_permissions']);
    }

    private function owns(User $user, Team $team): bool
    {
        return $user->exists && $team->exists && (int) $team->owner_id === (int) $user->getKey();
    }
}

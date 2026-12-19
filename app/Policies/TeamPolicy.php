<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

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
        return $user->isSuperAdmin() || $this->owns($user, $team);
    }

    public function update(User $user, Team $team): bool
    {
        return $this->owns($user, $team);
    }

    public function manageCaptains(User $user, Team $team): bool
    {
        return $this->owns($user, $team);
    }

    public function transferOwnership(User $user, Team $team): bool
    {
        return $this->owns($user, $team);
    }

    private function owns(User $user, Team $team): bool
    {
        return $user->exists && $team->exists && (int) $team->owner_id === (int) $user->getKey();
    }
}

<?php

namespace App\Services;

use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

/** Read-only projection of the current session account; never accepts a visitor-supplied ID. */
class PublicAccountSummary
{
    /** @return array{name:string,username:string,avatar:string,rank:int,wallet:float,gift:float,pro:bool,teamAccess:bool,unread:int}|null */
    public function forAuthenticatedUser(): ?array
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            return null;
        }

        return [
            'name' => $user->displayName(),
            'username' => (string) $user->username,
            'avatar' => $user->avatar(),
            'rank' => (int) $user->placement(),
            'wallet' => (float) $user->wallet,
            'gift' => $user->getGiftWallet(),
            'pro' => $this->hasActivePro($user),
            'teamAccess' => config('teams.dashboard_enabled') && Gate::forUser($user)->allows('accessDashboard', Team::class),
            'unread' => $user->unreadNotifications()->whereIn('type', config('app.dashboard.notificationTypes', []))->count(),
        ];
    }

    private function hasActivePro(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        // User::isVIP() persists the cached flag; a public page must only read.
        $raw = $user->meta()->where('key', 'isPro')->latest('id')->value('value');
        $payload = is_string($raw) ? json_decode($raw, true) : null;
        $expiry = is_array($payload) ? ($payload['expired_at'] ?? null) : null;
        if (!is_string($expiry) || trim($expiry) === '') {
            return false;
        }
        try {
            return Carbon::parse($expiry)->greaterThanOrEqualTo(now());
        } catch (InvalidArgumentException) {
            return false;
        }
    }
}

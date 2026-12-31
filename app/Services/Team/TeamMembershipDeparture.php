<?php

namespace App\Services\Team;

use App\Enums\TeamCaptainPermission;
use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TeamMembershipDeparture
{
    public const LAST_MEMBER_MESSAGE = 'آخرین عضو تیم نمی‌تواند خارج یا حذف شود. ابتدا باید وضعیت تیم تعیین تکلیف شود.';

    public function __construct(private TeamSettings $settings)
    {
    }

    public function leave(User $member, Team $team): void
    {
        $this->remove($member, $member, $team, false);
    }

    public function kick(User $actor, User $member, Team $team): void
    {
        $this->remove($actor, $member, $team, true);
    }

    private function remove(User $actor, User $member, Team $team, bool $kick): void
    {
        if (!$actor->exists || !$member->exists || !$team->exists) {
            throw new AuthorizationException();
        }

        DB::transaction(function () use ($actor, $member, $team, $kick): void {
            $this->settings->lockGameAndSettings($team->game()->firstOrFail());
            $users = User::withTrashed()->whereIn('id', [$actor->id, $member->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $actor = $users->get($actor->id);
            $member = $users->get($member->id);
            if (!$actor || !$member || $actor->trashed() || $actor->inactive || $actor->isFullyBlocked()) {
                throw new AuthorizationException();
            }
            $team = Team::query()->lockForUpdate()->findOrFail($team->id);
            if ($kick) {
                Gate::forUser($actor)->authorize('hasCaptainCapability', [$team, TeamCaptainPermission::ManageMembership]);
                if ((int) $member->id === (int) $team->owner_id || (int) $actor->id === (int) $member->id) {
                    throw new AuthorizationException();
                }
            }
            $this->detachLocked($actor, $member, $team, $kick ? 'kicked' : 'left');
        }, 3);
    }

    /** Internal operation: caller must hold the settings, user and team locks. */
    public function detachLocked(User $actor, User $member, Team $team, string $event): void
    {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException('Departure requires a membership transaction.');
        }
        $members = DB::table('team_memberships')->where('team_id', $team->id)
            ->orderBy('id')->lockForUpdate()->get();
        $membership = $members->firstWhere('user_id', $member->id);
        if (!$membership) {
            throw ValidationException::withMessages(['membership' => 'عضویت فعلی یافت نشد. صفحه را دوباره باز کنید.']);
        }
        // An explicit, authorized dissolution is required; leaving never dissolves a team.
        if ($members->count() <= 1) {
            throw ValidationException::withMessages(['membership' => self::LAST_MEMBER_MESSAGE]);
        }
        if ($membership->captain_priority !== null) {
            $before = $members->filter(fn ($row) => $row->captain_priority !== null)
                ->sortBy('captain_priority')->map(fn ($row) => [
                    'user_id' => (int) $row->user_id,
                    'priority' => (int) $row->captain_priority,
                    'permissions' => json_decode($row->captain_permissions ?? '[]', true, 512, JSON_THROW_ON_ERROR),
                ])->values()->all();
            $after = array_values(array_filter($before, fn ($row) => $row['user_id'] !== (int) $member->id));
            DB::table('team_captain_revisions')->insert([
                'team_id' => $team->id, 'actor_id' => $actor->id,
                'old_values' => json_encode($before, JSON_THROW_ON_ERROR),
                'new_values' => json_encode($after, JSON_THROW_ON_ERROR), 'created_at' => now(),
            ]);
        }
        DB::table('team_memberships')->where('id', $membership->id)->delete();
        DB::table('team_membership_events')->insert([
            'team_id' => $team->id, 'user_id' => $member->id, 'actor_id' => $actor->id,
            'event' => $event, 'details' => json_encode([
                'membership_id' => $membership->id, 'joined_at' => $membership->created_at,
                'captain_priority' => $membership->captain_priority,
            ], JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
        app(TeamRealtime::class)->teamChanged($team, [(int) $member->id, (int) $actor->id]);
        app(TeamRealtime::class)->publicChanged($team);
        // Official roster locks deliberately survive membership removal.
    }
}

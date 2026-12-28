<?php

namespace App\Services\Team;

use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class TeamLifecycle
{
    public function __construct(private TeamSettings $settings, private TeamDissolutionGuard $guard)
    {
    }

    public function suspend(User $actor, Team $team, string $reason): void
    {
        $this->transition($actor, $team, 'suspended', $reason);
    }

    public function restore(User $actor, Team $team, string $reason): void
    {
        $this->transition($actor, $team, 'active', $reason);
    }

    public function dissolve(User $actor, Team $team, string $reason): void
    {
        $this->transition($actor, $team, 'dissolved', $reason);
    }

    /** Owner dashboard action must not inherit the administrator override. */
    public function dissolveAsOwner(User $actor, Team $team, string $reason): void
    {
        $this->transition($actor, $team, 'dissolved', $reason, true);
    }

    private function transition(User $actor, Team $team, string $next, string $reason, bool $ownerOnly = false): void
    {
        if (!$actor->exists || !$team->exists) {
            throw new AuthorizationException();
        }
        $reason = trim($reason);
        Validator::make(['reason' => $reason], ['reason' => ['required', 'string', 'max:2000']])->validate();

        DB::transaction(function () use ($actor, $team, $next, $reason, $ownerOnly): void {
            $this->settings->lockGameAndSettings($team->game()->firstOrFail());
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $team = Team::query()->lockForUpdate()->findOrFail($team->id);
            if ($ownerOnly && (int) $team->owner_id !== (int) $actor->id) {
                throw new AuthorizationException();
            }
            Gate::forUser($actor)->authorize($next === 'dissolved' ? 'dissolve' : 'manageLifecycle', $team);
            $previous = $team->lifecycle_status;
            if ($previous === $next) {
                return;
            }
            if ($previous === 'dissolved' || !in_array($previous, ['active', 'suspended'], true)) {
                throw ValidationException::withMessages(['team' => 'تغییر وضعیت تیم مجاز نیست.']);
            }
            if ($next === 'dissolved') {
                // Keep the roster check here even after replacing the clearance adapter.
                if (DB::table('team_roster_locks')->where('team_id', $team->id)->whereNull('released_at')->lockForUpdate()->first(['id'])) {
                    throw ValidationException::withMessages(['team' => 'ترکیب رسمی فعال مانع انحلال تیم است.']);
                }
                $this->guard->assertClear($team);
            }
            if ($next === 'active' && !DB::table('team_memberships')->where('team_id', $team->id)->lockForUpdate()->first(['id'])) {
                throw ValidationException::withMessages(['team' => 'تیم فعال باید حداقل یک عضو داشته باشد.']);
            }

            // Capture current recipients before dissolution removes memberships.
            app(TeamRealtime::class)->teamChanged($team);
            if ($previous === 'active') {
                app(TeamRealtime::class)->publicChanged($team);
            }
            $team->forceFill(['lifecycle_status' => $next])->save();
            if ($next === 'active') {
                app(TeamRealtime::class)->publicChanged($team);
            }
            if ($next !== 'active') {
                // Invalidate outstanding consent and secrets rather than restoring stale grants.
                $requests = DB::table('team_membership_requests')->where('team_id', $team->id)
                    ->whereIn('status', ['pending', 'transfer_ready'])->lockForUpdate()->get();
                foreach ($requests as $request) {
                    app(TeamRealtime::class)->usersChanged([(int) $request->user_id]);
                    DB::table('team_membership_requests')->where('id', $request->id)->update(['status' => 'cancelled', 'updated_at' => now()]);
                    DB::table('team_membership_events')->insert([
                        'team_id' => $team->id, 'user_id' => $request->user_id, 'actor_id' => $actor->id,
                        'request_id' => $request->id, 'event' => 'cancelled',
                        'details' => json_encode(['reason' => 'team_'.$next], JSON_THROW_ON_ERROR), 'created_at' => now(),
                    ]);
                }
                $membershipChallenges = DB::table('team_membership_transfers')->where(function ($query) use ($team) {
                    $query->where('source_team_id', $team->id)->orWhere('target_team_id', $team->id);
                })->whereIn('status', ['sending', 'pending'])->lockForUpdate()->pluck('user_id')->all();
                app(TeamRealtime::class)->usersChanged($membershipChallenges);
                $ownershipChallenges = DB::table('team_ownership_transfers')->where('team_id', $team->id)
                    ->whereIn('status', ['sending', 'pending'])->lockForUpdate()->get(['owner_id', 'recipient_id']);
                foreach ($ownershipChallenges as $challenge) {
                    app(TeamRealtime::class)->usersChanged([(int) $challenge->owner_id, (int) $challenge->recipient_id]);
                }
                DB::table('team_membership_transfers')->where(function ($query) use ($team) {
                    $query->where('source_team_id', $team->id)->orWhere('target_team_id', $team->id);
                })->whereIn('status', ['sending', 'pending'])->update([
                    'status' => 'superseded', 'code_digest' => null, 'updated_at' => now(),
                ]);
                DB::table('team_ownership_transfers')->where('team_id', $team->id)->whereIn('status', ['sending', 'pending'])->update([
                    'status' => 'superseded', 'owner_code_digest' => null, 'recipient_code_digest' => null, 'updated_at' => now(),
                ]);
            }
            if ($next === 'dissolved') {
                $members = DB::table('team_memberships')->where('team_id', $team->id)->orderBy('id')->lockForUpdate()->get();
                $captains = $members->filter(fn ($row) => $row->captain_priority !== null)->sortBy('captain_priority')->map(fn ($row) => [
                    'user_id' => (int) $row->user_id, 'priority' => (int) $row->captain_priority,
                    'permissions' => json_decode($row->captain_permissions ?? '[]', true, 512, JSON_THROW_ON_ERROR),
                ])->values()->all();
                if ($captains !== []) {
                    DB::table('team_captain_revisions')->insert([
                        'team_id' => $team->id, 'actor_id' => $actor->id,
                        'old_values' => json_encode($captains, JSON_THROW_ON_ERROR), 'new_values' => '[]', 'created_at' => now(),
                    ]);
                }
                foreach ($members as $member) {
                    DB::table('team_membership_events')->insert([
                        'team_id' => $team->id, 'user_id' => $member->user_id, 'actor_id' => $actor->id,
                        'event' => 'team_dissolved', 'details' => json_encode([
                            'membership_id' => $member->id, 'joined_at' => $member->created_at,
                        ], JSON_THROW_ON_ERROR), 'created_at' => now(),
                    ]);
                }
                DB::table('team_memberships')->where('team_id', $team->id)->delete();
            }
            DB::table('team_lifecycle_revisions')->insert([
                'team_id' => $team->id, 'actor_id' => $actor->id, 'previous_status' => $previous,
                'new_status' => $next, 'reason' => $reason, 'created_at' => now(),
            ]);
        }, 3);
    }
}

<?php

namespace App\Services\Team;

use App\Enums\TeamCaptainPermission;
use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TeamCaptainService
{
    /**
     * Replace the complete captain assignment set. Omitted members are revoked.
     * Each row contains user_id, priority (1-3), and optional permissions.
     * Dashboard callers supply the revision they read to prevent lost updates.
     */
    public function replace(User $actor, Team $team, array $assignments, ?int $expectedRevision = null): void
    {
        if (!$actor->exists) {
            throw new AuthorizationException();
        }

        DB::transaction(function () use ($actor, $team, $assignments, $expectedRevision): void {
            $actor = User::query()->lockForUpdate()->findOrFail($actor->getKey());
            $team = Team::query()->lockForUpdate()->findOrFail($team->getKey());
            Gate::forUser($actor)->authorize('manageCaptains', $team);

            if ($expectedRevision !== null && $expectedRevision !== $this->revision($team)) {
                throw ValidationException::withMessages(['captains' => 'ترکیب کاپیتان‌ها تغییر کرده است. صفحه را دوباره باز کنید.']);
            }

            $after = $this->validate($assignments);
            $members = DB::table('team_memberships')->where('team_id', $team->getKey())
                ->orderBy('id')->lockForUpdate()->get(['id', 'user_id', 'captain_priority', 'captain_permissions']);
            $byUser = $members->keyBy('user_id');
            $before = [];

            foreach ($members as $member) {
                if ($member->captain_priority !== null) {
                    $before[] = [
                        'user_id' => (int) $member->user_id,
                        'priority' => (int) $member->captain_priority,
                        'permissions' => json_decode($member->captain_permissions ?? '[]', true, 512, JSON_THROW_ON_ERROR),
                    ];
                }
            }

            foreach ($after as $assignment) {
                $userId = $assignment['user_id'];
                $candidate = User::query()->find($userId);
                if (!$byUser->has($userId) || $userId === (int) $team->owner_id
                    || !$candidate || $candidate->inactive || $candidate->isFullyBlocked()
                    || !app(\App\Services\Team\Finance\TeamMembershipValidity::class)->permits($team, $userId)) {
                    throw ValidationException::withMessages(['captains' => 'فقط اعضای فعلی واجد شرایط که مالک نیستند می‌توانند کاپیتان شوند.']);
                }
            }

            usort($before, fn (array $a, array $b) => $a['priority'] <=> $b['priority']);
            if ($before === $after) {
                return;
            }

            // Clear previous slots first, allowing priority swaps under the
            // unique key. All assignments and the audit row commit together.
            DB::table('team_memberships')->where('team_id', $team->getKey())
                ->whereNotNull('captain_priority')->update([
                    'captain_priority' => null,
                    'captain_permissions' => null,
                    'updated_at' => now(),
                ]);

            foreach ($after as $assignment) {
                DB::table('team_memberships')->where('id', $byUser->get($assignment['user_id'])->id)->update([
                    'captain_priority' => $assignment['priority'],
                    'may_publish' => false,
                    'captain_permissions' => json_encode($assignment['permissions'], JSON_THROW_ON_ERROR),
                    'updated_at' => now(),
                ]);
            }

            DB::table('team_captain_revisions')->insert([
                'team_id' => $team->getKey(),
                'actor_id' => $actor->getKey(),
                'old_values' => json_encode($before, JSON_THROW_ON_ERROR),
                'new_values' => json_encode($after, JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
            app(TeamRealtime::class)->teamChanged($team);
            $publicSlots = static fn (array $assignments): array => array_map(
                fn (array $assignment): array => [$assignment['user_id'], $assignment['priority']],
                $assignments
            );
            if ($publicSlots($before) !== $publicSlots($after)) {
                app(TeamRealtime::class)->publicChanged($team);
            }
        }, 3);
    }

    public function revision(Team $team): int
    {
        return (int) DB::table('team_captain_revisions')->where('team_id', $team->id)->max('id');
    }

    private function validate(array $assignments): array
    {
        $validated = Validator::make(['captains' => $assignments], [
            'captains' => ['present', 'array', 'list', 'max:3'],
            'captains.*' => ['required', 'array:user_id,priority,permissions'],
            'captains.*.user_id' => ['required', 'integer', 'min:1', 'distinct'],
            'captains.*.priority' => ['required', 'integer', 'between:1,3', 'distinct'],
            'captains.*.permissions' => ['sometimes', 'array', 'list'],
            'captains.*.permissions.*' => ['required', 'string', Rule::enum(TeamCaptainPermission::class)],
        ])->validate();

        $result = [];
        foreach ($validated['captains'] as $row) {
            $permissions = array_values(array_unique($row['permissions'] ?? TeamCaptainPermission::defaults()));
            sort($permissions);
            $result[] = [
                'user_id' => (int) $row['user_id'],
                'priority' => (int) $row['priority'],
                'permissions' => $permissions,
            ];
        }
        usort($result, fn (array $a, array $b) => $a['priority'] <=> $b['priority']);

        return $result;
    }
}

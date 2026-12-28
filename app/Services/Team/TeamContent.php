<?php

namespace App\Services\Team;

use App\Enums\TeamCaptainPermission;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TeamContent
{
    public function publish(User $actor, Team $team, string $body): int
    {
        $body = trim($body);
        if ($body === '' || mb_strlen($body) > 5000) {
            throw ValidationException::withMessages(['body' => 'متن محتوا باید بین ۱ تا ۵۰۰۰ نویسه باشد.']);
        }

        return $this->locked($actor, $team, function (User $actor, Team $team) use ($body): int {
            Gate::forUser($actor)->authorize('publishContent', $team);
            $id = DB::table('team_posts')->insertGetId([
                'team_id' => $team->id, 'author_id' => $actor->id, 'body' => $body,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            app(TeamRealtime::class)->teamChanged($team);
            app(TeamRealtime::class)->publicChanged($team);

            app(TeamFollowerEvents::class)->enqueue('post', (string) $id, (int) $actor->id);

            return $id;
        });
    }

    public function remove(User $actor, Team $team, int $postId): void
    {
        $this->locked($actor, $team, function (User $actor, Team $team) use ($postId): void {
            Gate::forUser($actor)->authorize('hasCaptainCapability', [$team, TeamCaptainPermission::ManageContent]);
            $post = DB::table('team_posts')->where('team_id', $team->id)->where('id', $postId)->lockForUpdate()->first();
            abort_unless($post, 404);
            if ($post->removed_at !== null) {
                return;
            }
            DB::table('team_posts')->where('id', $postId)->update([
                'removed_at' => now(), 'removed_by' => $actor->id, 'updated_at' => now(),
            ]);
            app(TeamRealtime::class)->teamChanged($team);
            app(TeamRealtime::class)->publicChanged($team);
        });
    }

    public function grant(User $actor, Team $team, int $memberId, bool $allow): void
    {
        $this->locked($actor, $team, function (User $actor, Team $team) use ($memberId, $allow): void {
            Gate::forUser($actor)->authorize('update', $team);
            $member = DB::table('team_memberships')->where('team_id', $team->id)->where('user_id', $memberId)
                ->whereNull('captain_priority')->lockForUpdate()->first();
            abort_unless($member && $memberId !== (int) $team->owner_id, 404);
            if ((bool) $member->may_publish === $allow) {
                return;
            }
            DB::table('team_memberships')->where('id', $member->id)->update(['may_publish' => $allow, 'updated_at' => now()]);
            DB::table('team_membership_events')->insert([
                'team_id' => $team->id, 'user_id' => $memberId, 'actor_id' => $actor->id,
                'event' => 'publication_permission_changed',
                'details' => json_encode(['membership_id' => $member->id, 'allowed' => $allow], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
            app(TeamRealtime::class)->teamChanged($team);
        });
    }

    private function locked(User $actor, Team $team, callable $operation): mixed
    {
        return DB::transaction(function () use ($actor, $team, $operation) {
            app(TeamSettings::class)->lockGameAndSettings($team->game()->firstOrFail());
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $team = Team::query()->lockForUpdate()->findOrFail($team->id);
            abort_unless($team->isActive() && $team->game()->where('teams_enabled', true)->where('publish', 1)->exists(), 404);

            return $operation($actor, $team);
        }, 3);
    }
}

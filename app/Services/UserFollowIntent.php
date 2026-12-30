<?php

namespace App\Services;

use App\Models\Like;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Explicit user-follow intent for modern clients; legacy toggle callers stay unchanged. */
final class UserFollowIntent
{
    public function set(User $actor, int $targetId, bool $following): array
    {
        if ((int) $actor->id === $targetId) {
            return ['ok' => false, 'msg' => 'خودتان را نمی‌توانید دنبال کنید.'];
        }

        return DB::transaction(function () use ($actor, $targetId, $following): array {
            // Serialize modern writes involving either user in a stable lock order.
            $users = User::query()->whereIn('id', [$actor->id, $targetId])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $actor = $users->get($actor->id);
            $target = $users->get($targetId);
            if (!$actor || !$target || $actor->inactive || $actor->isFullyBlocked()
                || $target->inactive || (int) $target->type === 0
                || $actor->isOnYourBlockList($targetId) || $actor->iAmInHisBlockList($targetId)) {
                return ['ok' => false, 'msg' => 'امکان دنبال کردن این کاربر وجود ندارد.'];
            }

            $query = $target->likes()->where('user_id', $actor->id)
                ->whereIn('action', [Like::FOLLOW, Like::FOLLOW_REQUEST]);
            $existing = (clone $query)->lockForUpdate()->get();
            $followed = $existing->contains('action', Like::FOLLOW);
            $requested = $existing->contains('action', Like::FOLLOW_REQUEST);

            if (!$following) {
                // Remove only follow/request records, never unrelated saves.
                $query->delete();
                return ['ok' => true, 'status' => $requested && !$followed ? 'unrequested' : 'unfollow'];
            }
            if ($followed || $requested) {
                return ['ok' => true, 'status' => $followed ? 'followed' : 'requested'];
            }

            // Preserve the established private-profile approval and notification behavior.
            return $actor->toggleFollow($target);
        });
    }
}

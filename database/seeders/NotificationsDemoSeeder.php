<?php

namespace Database\Seeders;

use App\Models\Like;
use App\Models\User;
use App\Notifications\User\AuthNotifications;
use App\Notifications\User\FollowNotifications;
use App\Notifications\User\FollowRequestNotification;
use Illuminate\Database\Seeder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;

/**
 * Demo rows for the dashboard notifications page (Figma 4312:188452 / 5596:298113).
 *
 *   php artisan db:seed --class=NotificationsDemoSeeder            # first user
 *   NTF_USER_ID=12 php artisan db:seed --class=NotificationsDemoSeeder
 *   NTF_CLEAN=1 php artisan db:seed --class=NotificationsDemoSeeder  # remove demo rows only
 *
 * Every row carries `"demo":true` in its data so it can be removed again.
 */
class NotificationsDemoSeeder extends Seeder
{
    public function run(): void
    {
        $target = env('NTF_USER_ID') ? User::find(env('NTF_USER_ID')) : User::orderBy('id')->first();
        if (!$target) {
            $this->command->error('Target user not found.');
            return;
        }

        $morph = (new User)->getMorphClass();

        DatabaseNotification::where('notifiable_type', $morph)
            ->where('notifiable_id', $target->id)
            ->where('data', 'like', '%"demo":true%')
            ->delete();
        Like::where('likeable_type', $morph)
            ->where('likeable_id', $target->id)
            ->where('action', Like::FOLLOW_REQUEST)
            ->where('value', 'demo')
            ->delete();

        if (env('NTF_CLEAN')) {
            $this->command->info("Demo notifications removed for user #{$target->id}.");
            return;
        }

        $actors = User::where('id', '!=', $target->id)->orderBy('id')->take(3)->get();
        if ($actors->isEmpty()) {
            $this->command->error('At least one other user is required.');
            return;
        }
        $first = $actors->first();

        // A pending follow request needs a matching row on the target user
        Like::create([
            'user_id'       => $first->id,
            'action'        => Like::FOLLOW_REQUEST,
            'value'         => 'demo',
            'likeable_type' => $morph,
            'likeable_id'   => $target->id,
        ]);

        $login  = ['title' => 'ورود به سیستم', 'text' => 'ورود به سیستم', 'type' => 'ورود به سیستم'];
        $logout = ['title' => 'خروج از سیستم', 'text' => 'خروج از سیستم', 'type' => 'خروج از سیستم'];
        $follow = fn (User $u) => [
            'title'       => "شما توسط {$u->displayNameWithlink()} فالو شدید",
            'text'        => "شما توسط {$u->displayNameWithlink()} فالو شدید",
            'type'        => 'فالو شدید',
            'follower_id' => $u->id,
        ];
        $group = [
            'title'        => $actors->map->displayNameWithlink()->join('، ') . ' شما را دنبال می‌کنند',
            'text'         => 'شما را دنبال می‌کنند',
            'type'         => 'فالو شدید',
            'follower_ids' => $actors->pluck('id')->all(),
        ];
        $request = [
            'title'        => 'درخواست دنبال کردن',
            'text'         => "{$first->displayNameWithlink()} می‌خواهد شما را دنبال کند",
            'type'         => 'درخواست دنبال کردن',
            'requester_id' => $first->id,
        ];

        // [type, data, minutes ago, read]
        $rows = [
            [AuthNotifications::class, $logout, 5, false],
            [FollowRequestNotification::class, $request, 20, false],
            [FollowNotifications::class, $follow($first), 45, false],
            [AuthNotifications::class, $login, 90, false],
            [FollowNotifications::class, $group, 150, false],
            [AuthNotifications::class, $logout, 300, true],
            [FollowNotifications::class, $follow($first), 400, true],
            [FollowNotifications::class, $group, 500, true],
            [AuthNotifications::class, $login, 700, true],
            [FollowNotifications::class, $follow($actors->last()), 900, true],
        ];

        foreach ($rows as [$type, $data, $minutes, $read]) {
            $at = now()->subMinutes($minutes);
            DatabaseNotification::create([
                'id'              => (string) Str::uuid(),
                'type'            => $type,
                'notifiable_type' => $morph,
                'notifiable_id'   => $target->id,
                'data'            => $data + ['demo' => true],
                'read_at'         => $read ? $at : null,
                'created_at'      => $at,
                'updated_at'      => $at,
            ]);
        }

        $this->command->info('Seeded ' . count($rows) . " demo notifications for user #{$target->id}.");
    }
}

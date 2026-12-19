<?php

namespace App\Listeners;

use App\Events\NotificationInboxChanged;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Log;

class BroadcastNotificationInboxChange implements ShouldHandleEventsAfterCommit
{
    public function handle(NotificationSent $event): void
    {
        if ($event->channel !== 'database'
            || !($event->notifiable instanceof User)
            || config('broadcasting.default') !== 'pusher'
            || !$event->notifiable->getKey()) {
            return;
        }

        // Realtime delivery is advisory. A failed socket must not fail the stored notification.
        try {
            event(new NotificationInboxChanged((int) $event->notifiable->getKey()));
        } catch (\Throwable $exception) {
            Log::warning('Notification inbox broadcast failed', ['exception' => get_class($exception)]);
        }
    }
}

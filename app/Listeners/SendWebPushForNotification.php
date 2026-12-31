<?php

namespace App\Listeners;

use App\Models\PushSubscription;
use App\Models\User;
use App\Services\WebPushService;
use Illuminate\Notifications\Events\NotificationSent;

/**
 * Mirrors every stored (database) user notification as a browser push.
 */
class SendWebPushForNotification
{
    public function handle(NotificationSent $event): void
    {
        if ($event->channel !== 'database' || !($event->notifiable instanceof User)) {
            return;
        }
        // Membership finance notices are private inbox-only; never mirror financial details to a device.
        if ($event->notification instanceof \App\Notifications\Team\TeamMembershipFinanceNotice
            || $event->notification instanceof \App\Notifications\Team\TeamFollowerNotice
            || $event->notification instanceof \App\Notifications\Team\TeamMembershipNotice) {
            return;
        }
        if (!WebPushService::enabled()) {
            return;
        }
        $userId = $event->notifiable->getKey();

        // Cheap pre-check so bulk announcements skip users without subscriptions.
        if (!PushSubscription::where('user_id', $userId)->exists()) {
            return;
        }

        $data = is_object($event->response) && isset($event->response->data)
            ? (array) $event->response->data
            : [];

        $title = $data['title'] ?? $data['type'] ?? 'اعلان جدید';
        $body  = $data['text'] ?? $data['message'] ?? $data['body'] ?? '';
        if (is_array($title)) { $title = 'اعلان جدید'; }
        if (is_array($body))  { $body = ''; }

        $url = route('dashboard.notifications');

        app()->terminating(function () use ($userId, $title, $body, $url) {
            WebPushService::sendToUser($userId, strip_tags((string) $title), strip_tags((string) $body), $url, 'notif');
        });
    }
}

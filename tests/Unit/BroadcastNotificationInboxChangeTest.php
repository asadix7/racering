<?php

namespace Tests\Unit;

use App\Events\NotificationInboxChanged;
use App\Listeners\BroadcastNotificationInboxChange;
use App\Models\User;
use App\Notifications\NewAnnouncement;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class BroadcastNotificationInboxChangeTest extends TestCase
{
    public function test_database_notification_invalidates_only_the_recipient_inbox(): void
    {
        config(['broadcasting.default' => 'pusher']);
        Event::fake([NotificationInboxChanged::class]);
        $user = new User();
        $user->id = 42;

        $listener = new BroadcastNotificationInboxChange();
        $this->assertInstanceOf(ShouldHandleEventsAfterCommit::class, $listener);
        $listener->handle(new NotificationSent($user, new NewAnnouncement('private title', 'private body'), 'database'));

        Event::assertDispatched(NotificationInboxChanged::class, function (NotificationInboxChanged $event) {
            return (string) $event->broadcastOn() === 'private-App.Models.User.42'
                && $event->broadcastAs() === 'notifications.changed'
                && $event->broadcastWith() === ['changed' => true];
        });
    }

    public function test_non_database_and_disabled_transport_do_not_publish(): void
    {
        Event::fake([NotificationInboxChanged::class]);
        $user = new User();
        $user->id = 42;
        $listener = new BroadcastNotificationInboxChange();
        $notification = new NewAnnouncement('title', 'body');

        config(['broadcasting.default' => 'pusher']);
        $listener->handle(new NotificationSent($user, $notification, 'mail'));
        config(['broadcasting.default' => 'null']);
        $listener->handle(new NotificationSent($user, $notification, 'database'));

        Event::assertNotDispatched(NotificationInboxChanged::class);
    }
}

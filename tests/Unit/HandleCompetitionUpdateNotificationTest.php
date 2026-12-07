<?php

namespace Tests\Unit;

use App\Enums\CompetitionLogStatus;
use App\Enums\CompetitionStatus;
use App\Events\Competition\CompetitionUpdated;
use App\Listeners\Competition\HandleCompetitionUpdateNotification;
use App\Models\Competition\Competition;
use App\Models\User;
use App\Notifications\competition\CompetitionChangedNotification;
use App\Services\CompetitionLogger;
use Illuminate\Support\Facades\Notification;
use Mockery;
use Tests\TestCase;

class HandleCompetitionUpdateNotificationTest extends TestCase
{
    public function test_notifies_participants_and_followers_and_logs_a_reschedule()
    {
        $competition = Mockery::mock(Competition::class);
        $changes = ['start_at' => '2024-01-01'];
        $this->expectNotifications($competition, $changes);

        $logger = Mockery::mock(CompetitionLogger::class);
        $logger->shouldReceive('setCompetitionLogChanges')->once()->with($competition, $changes, []);

        (new HandleCompetitionUpdateNotification($logger))->handle(new CompetitionUpdated($competition, $changes));
    }

    public function test_notifies_participants_and_followers_and_logs_a_cancellation()
    {
        $competition = Mockery::mock(Competition::class);
        $competition->shouldReceive('isCanceled')->once()->with(CompetitionStatus::CANCELED)->andReturnTrue();
        $changes = [CompetitionLogStatus::CANCELING_KEY_ACTION => CompetitionStatus::CANCELED];
        $oldData = ['status' => CompetitionStatus::IN_PROGRESS];
        $this->expectNotifications($competition, $changes);

        $logger = Mockery::mock(CompetitionLogger::class);
        $logger->shouldReceive('setCompetitionLogChanges')->once()->with($competition, $changes, $oldData);

        (new HandleCompetitionUpdateNotification($logger))->handle(
            new CompetitionUpdated($competition, ['status' => CompetitionStatus::CANCELED], $oldData)
        );
    }

    private function expectNotifications(Competition $competition, array $changes): void
    {
        $participant = new User();
        $participant->id = 1;
        $follower = new User();
        $follower->id = 2;

        $competition->shouldReceive('participants->with->get')->andReturn(collect([(object) ['user' => $participant]]));
        $competition->shouldReceive('followers->get')->andReturn(collect([(object) ['user' => $follower]]));

        $this->expectNotification($participant, new CompetitionChangedNotification($competition, $changes, true));
        $this->expectNotification($follower, new CompetitionChangedNotification($competition, $changes, false));
    }

    private function expectNotification(User $user, CompetitionChangedNotification $expected): void
    {
        Notification::shouldReceive('send')->once()->withArgs(
            fn ($recipients, $notification) => $recipients->all() === [$user] && $notification == $expected
        );
    }
}

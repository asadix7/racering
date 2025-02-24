<?php

namespace Tests\Unit;

use App\Enums\CompetitionLogStatus;
use App\Enums\CompetitionStatus;
use App\Events\Competition\CompetitionUpdated;
use App\Listeners\Competition\HandleCompetitionUpdateNotification;
use App\Models\Competition\Competition;
use App\Models\Participant;
use App\Models\User;
use App\Notifications\competition\CompetitionChangedNotification;
use App\Services\CompetitionLogger;
use Illuminate\Support\Facades\Notification;
use Mockery;
use Tests\TestCase;

class HandleCompetitionUpdateNotificationTest extends TestCase
{
    public function testHandleCallsCorrectMethods()
    {
        // ایجاد یک Mockery جدید برای user
        $userMock = Mockery::mock(User::class);
        $userMock->shouldReceive('getAttribute')->with('name')->andReturn('John Doe');

        // ایجاد یک Mockery برای participants
        $participantsMock = Mockery::mock(Participant::class);

        // ایجاد Mockery برای competition
        $competitionMock = Mockery::mock(Competition::class);
        $competitionMock->shouldReceive('isCanceled')->andReturn(false);
        $competitionMock->shouldReceive('isEnd')->andReturn(false);
        $competitionMock->shouldReceive('participants')->andReturn($participantsMock);

        // ایجاد Mockery برای followers
        $followersMock = Mockery::mock(Follower::class);

        // ایجاد listener با استفاده از Mockery برای competitionLogger
        $competitionLoggerMock = Mockery::mock(CompetitionLogger::class);
        $listener              = new HandleCompetitionUpdateNotification($competitionLoggerMock);

        // ایجاد Mockery برای eventMock
        $eventMock              = Mockery::mock(CompetitionUpdated::class);
        $eventMock->changes     = ['start_at' => '2024-01-01'];
        $eventMock->competition = $competitionMock;

        // Expectation برای notifyParticipants
        Notification::fake();
        $participantsMock->shouldReceive('pluck')->with('user')->andReturn(collect([$userMock]));
        Notification::shouldReceive('send')
            ->once()
            ->with(collect([$userMock]), new CompetitionChangedNotification($competitionMock, ['start_at' => '2024-01-01'], true));

        // Expectation برای notifyFollowers
        $followersMock->shouldReceive('pluck')->with('user')->andReturn(collect([$userMock]));
        Notification::shouldReceive('send')
            ->once()
            ->with(collect([$userMock]), new CompetitionChangedNotification($competitionMock, ['start_at' => '2024-01-01'], false));

        // فراخوانی متد handle در listener با استفاده از eventMock
        $listener->handle($eventMock);

        // اعلام اطمینان از ارسال Notification مناسب به کاربران
        Notification::assertSentTo(collect([$userMock]), CompetitionChangedNotification::class);
    }
    public function testHandleWithCanceledStatus()
    {
        $competitionLoggerMock = Mockery::mock(CompetitionLogger::class);
        $listener              = new HandleCompetitionUpdateNotification($competitionLoggerMock);

        $competitionMock = Mockery::mock(Competition::class);
        $competitionMock->shouldReceive('isCanceled')->andReturn(true);
        $competitionMock->shouldReceive('isEnd')->andReturn(false);

        $eventMock = Mockery::mock(CompetitionUpdated::class, [
            'competition' => $competitionMock,
            'changes'     => ['start_at' => '2024-01-01'],
            'oldData'     => ['start_at' => '2023-01-01'],
        ]);


        $competitionLoggerMock->shouldReceive('setCompetitionLogChanges')
            ->once()
            ->with($competitionMock, [CompetitionLogStatus::CANCELING_KEY_ACTION => CompetitionStatus::CANCELED], ['status' => CompetitionStatus::IN_PROGRESS]);

        Notification::fake();

        $listener->handle($eventMock);

        Notification::assertSentTo(
            $competitionMock->participants()->with('user')->get()->pluck('user'),
            CompetitionChangedNotification::class
        );
    }
}

<?php

namespace Tests\Feature;

use App\Events\TeamDashboardUpdated;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamRealtime;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamRealtimeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_event_contains_only_refresh_hint_on_private_user_channels(): void
    {
        $event = new TeamDashboardUpdated([2, 3]);
        $this->assertInstanceOf(ShouldBroadcast::class, $event);
        $this->assertInstanceOf(ShouldDispatchAfterCommit::class, $event);
        $this->assertSame('teams.updated', $event->broadcastAs());
        $this->assertSame(['refresh' => true], $event->broadcastWith());
        $this->assertSame(['private-App.Models.User.2', 'private-App.Models.User.3'], array_map(fn ($channel) => $channel->name, $event->broadcastOn()));
    }

    public function test_manager_refresh_is_targeted_and_deduplicated(): void
    {
        Event::fake([TeamDashboardUpdated::class]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $candidate = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $team->members()->attach($member->id, ['game_id' => $team->game_id]);
        DB::transaction(fn () => app(TeamRealtime::class)->teamChanged($team, [$candidate->id, $owner->id], true));
        Event::assertDispatched(TeamDashboardUpdated::class, function ($event) use ($owner, $candidate) {
            $ids = [(int) $owner->id, (int) $candidate->id];
            sort($ids);

            return array_map(fn ($channel) => $channel->name, $event->broadcastOn()) === array_map(fn ($id) => 'private-App.Models.User.'.$id, $ids);
        });
    }

    public function test_rollback_does_not_emit_refresh(): void
    {
        Event::fake([TeamDashboardUpdated::class]);
        DB::beginTransaction();
        try {
            app(TeamRealtime::class)->usersChanged([Seeded::MEMBER_ID]);
            Event::assertNotDispatched(TeamDashboardUpdated::class);
        } finally {
            DB::rollBack();
        }
        Event::assertNotDispatched(TeamDashboardUpdated::class);
    }
}

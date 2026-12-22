<?php

namespace Tests\Feature;

use App\Events\TeamDashboardUpdated;
use Illuminate\Support\Facades\Event;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamCaptainService;
use App\Services\Team\TeamMembershipExpiry;
use App\Services\Team\TeamMembershipDeparture;
use Illuminate\Auth\Access\AuthorizationException;
use App\Services\Team\TeamOwnershipSms;
use App\Services\Team\TeamOwnershipTransfer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamOwnershipTransferTest extends TestCase
{
    use DatabaseTransactions;

    private array $codes = [];

    private function fixture(bool $send = true): array
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $recipient = User::findOrFail(Seeded::MEMBER_ID);
        DB::table('users')->whereIn('id', [$owner->id, $recipient->id])->update(['phone_verified_at' => now()]);
        $owner->refresh();
        $recipient->refresh();
        $team = Team::factory()->for($owner, 'owner')->create();
        $team->members()->attach([$owner->id, $recipient->id], ['game_id' => $team->game_id]);
        $this->mock(TeamOwnershipSms::class, function ($mock) use ($owner, $recipient, $send) {
            if (!$send) {
                $mock->shouldNotReceive('send');

                return;
            }
            foreach (['owner' => $owner, 'recipient' => $recipient] as $side => $user) {
                $mock->shouldReceive('send')->once()->with((string) $user->phone, \Mockery::on(function ($code) use ($side) {
                    $this->codes[$side] = $code;

                    return preg_match('/^\d{6}$/D', $code) === 1;
                }), $side);
            }
        });

        return [$owner, $recipient, $team];
    }

    public function test_two_confirmations_change_owner_and_revoke_recipient_captain_role(): void
    {
        [$owner, $recipient, $team] = $this->fixture();
        app(TeamCaptainService::class)->replace($owner, $team, [['user_id' => $recipient->id, 'priority' => 1]]);
        $service = app(TeamOwnershipTransfer::class);
        $id = $service->issue($owner, $recipient, $team);
        $service->confirm($owner, $id, $this->codes['owner']);
        $this->assertEquals($owner->id, $team->fresh()->owner_id);
        $this->assertDatabaseHas('team_ownership_transfers', ['id' => $id, 'status' => 'pending', 'owner_code_digest' => null]);
        $service->confirm($recipient, $id, $this->codes['recipient']);
        $this->assertEquals($recipient->id, $team->fresh()->owner_id);
        $this->assertEquals($owner->id, $team->fresh()->creator_id);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $team->id, 'user_id' => $owner->id]);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $team->id, 'user_id' => $recipient->id, 'captain_priority' => null, 'captain_permissions' => null]);
        $this->assertDatabaseCount('team_captain_revisions', 2);
        $this->assertDatabaseHas('team_ownership_transfers', ['id' => $id, 'status' => 'completed', 'owner_code_digest' => null, 'recipient_code_digest' => null]);
        $this->assertDatabaseHas('team_membership_events', ['team_id' => $team->id, 'event' => 'ownership_transferred']);
        $this->expectException(ValidationException::class);
        $service->confirm($recipient, $id, $this->codes['recipient']);
    }

    public function test_recipient_can_reject_after_owner_confirms(): void
    {
        [$owner, $recipient, $team] = $this->fixture();
        $service = app(TeamOwnershipTransfer::class);
        $id = $service->issue($owner, $recipient, $team);
        $service->confirm($owner, $id, $this->codes['owner']);
        $service->reject($recipient, $id);
        $this->assertEquals($owner->id, $team->fresh()->owner_id);
        $this->assertDatabaseHas('team_ownership_transfers', ['id' => $id, 'status' => 'rejected', 'recipient_code_digest' => null]);
    }

    public function test_nonmember_is_not_eligible(): void
    {
        [$owner, $recipient, $team] = $this->fixture(false);
        $this->expectException(ValidationException::class);
        app(TeamOwnershipTransfer::class)->issue($owner, User::findOrFail(Seeded::VERIFIED_ID), $team);
    }

    public function test_expired_second_confirmation_does_not_transfer(): void
    {
        [$owner, $recipient, $team] = $this->fixture();
        $service = app(TeamOwnershipTransfer::class);
        $id = $service->issue($owner, $recipient, $team);
        $service->confirm($recipient, $id, $this->codes['recipient']);
        DB::table('team_ownership_transfers')->where('id', $id)->update(['expires_at' => now()->subSecond()]);
        try {
            $service->confirm($owner, $id, $this->codes['owner']);
            $this->fail('Expired code accepted.');
        } catch (ValidationException $exception) {
            $this->assertEquals($owner->id, $team->fresh()->owner_id);
            $this->assertDatabaseHas('team_ownership_transfers', ['id' => $id, 'status' => 'expired']);
        }
    }

    public function test_wrong_codes_lock_request_without_changing_owner(): void
    {
        [$owner, $recipient, $team] = $this->fixture();
        $service = app(TeamOwnershipTransfer::class);
        $id = $service->issue($owner, $recipient, $team);
        for ($i = 1; $i <= 5; $i++) {
            try {
                $service->confirm($recipient, $id, '000000');
                $this->fail('Invalid code accepted.');
            } catch (ValidationException $exception) {
                $this->assertDatabaseHas('team_ownership_transfers', ['id' => $id, 'recipient_attempts' => $i]);
            }
        }
        $this->assertEquals($owner->id, $team->fresh()->owner_id);
        $this->assertDatabaseHas('team_ownership_transfers', ['id' => $id, 'status' => 'locked', 'owner_code_digest' => null, 'recipient_code_digest' => null]);
    }

    public function test_nonmember_previous_owner_is_not_implicitly_enrolled(): void
    {
        [$owner, $recipient, $team] = $this->fixture();
        $team->members()->detach($owner->id);
        $service = app(TeamOwnershipTransfer::class);
        $id = $service->issue($owner, $recipient, $team);
        $service->confirm($owner, $id, $this->codes['owner']);
        $service->confirm($recipient, $id, $this->codes['recipient']);
        $this->assertDatabaseMissing('team_memberships', ['team_id' => $team->id, 'user_id' => $owner->id]);
        $this->assertEquals($recipient->id, $team->fresh()->owner_id);
    }
    public function test_wrong_side_and_unrelated_user_cannot_confirm(): void
    {
        [$owner, $recipient, $team] = $this->fixture();
        $service = app(TeamOwnershipTransfer::class);
        $id = $service->issue($owner, $recipient, $team);
        $this->assertNotSame($this->codes['owner'], $this->codes['recipient']);
        try {
            $service->confirm(User::findOrFail(Seeded::VERIFIED_ID), $id, $this->codes['owner']);
            $this->fail('Unrelated actor accepted.');
        } catch (AuthorizationException $exception) {
            $this->assertDatabaseHas('team_ownership_transfers', ['id' => $id, 'owner_attempts' => 0, 'recipient_attempts' => 0]);
        }
        try {
            $service->confirm($recipient, $id, $this->codes['owner']);
            $this->fail('Wrong-side code accepted.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseHas('team_ownership_transfers', ['id' => $id, 'recipient_attempts' => 1, 'recipient_confirmed_at' => null]);
        }
        $this->assertEquals($owner->id, $team->fresh()->owner_id);
    }

    public function test_departure_after_first_confirmation_invalidates_request(): void
    {
        [$owner, $recipient, $team] = $this->fixture();
        $service = app(TeamOwnershipTransfer::class);
        $id = $service->issue($owner, $recipient, $team);
        $service->confirm($owner, $id, $this->codes['owner']);
        app(TeamMembershipDeparture::class)->leave($recipient, $team);
        try {
            $service->confirm($recipient, $id, $this->codes['recipient']);
            $this->fail('Former member became owner.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseHas('team_ownership_transfers', ['id' => $id, 'status' => 'superseded', 'recipient_code_digest' => null]);
        }
        $this->assertEquals($owner->id, $team->fresh()->owner_id);
    }

    public function test_phone_change_invalidates_both_confirmations(): void
    {
        [$owner, $recipient, $team] = $this->fixture();
        $service = app(TeamOwnershipTransfer::class);
        $id = $service->issue($owner, $recipient, $team);
        $service->confirm($owner, $id, $this->codes['owner']);
        DB::table('users')->where('id', $owner->id)->update(['phone_verified_at' => null]);
        try {
            $service->confirm($recipient, $id, $this->codes['recipient']);
            $this->fail('Unverified phone accepted.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseHas('team_ownership_transfers', ['id' => $id, 'status' => 'superseded', 'owner_code_digest' => null, 'recipient_code_digest' => null]);
        }
        $this->assertEquals($owner->id, $team->fresh()->owner_id);
    }

    public function test_scheduler_expires_partial_confirmation_idempotently(): void
    {
        [$owner, $recipient, $team] = $this->fixture();
        $service = app(TeamOwnershipTransfer::class);
        $id = $service->issue($owner, $recipient, $team);
        $service->confirm($owner, $id, $this->codes['owner']);
        DB::table('team_ownership_transfers')->where('id', $id)->update(['expires_at' => now()->subSecond()]);
        $this->artisan('teams:expire-membership-requests')->assertExitCode(0);
        $this->assertDatabaseHas('team_ownership_transfers', ['id' => $id, 'status' => 'expired', 'owner_code_digest' => null, 'recipient_code_digest' => null]);
        $this->assertSame(0, app(TeamMembershipExpiry::class)->expireOwnershipTransfers());
        $this->assertEquals($owner->id, $team->fresh()->owner_id);
    }

    public function test_ownership_realtime_targets_participants_then_members(): void
    {
        [$owner, $recipient, $team] = $this->fixture();
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $team->members()->attach($other->id, ['game_id' => $team->game_id]);
        $team->members()->detach($owner->id);
        Event::fake([TeamDashboardUpdated::class]);
        $service = app(TeamOwnershipTransfer::class);
        $id = $service->issue($owner, $recipient, $team);
        $this->assertRefreshAudience([$owner->id, $recipient->id]);
        Event::fake([TeamDashboardUpdated::class]);
        $service->confirm($owner, $id, $this->codes['owner']);
        $this->assertRefreshAudience([$owner->id, $recipient->id]);
        Event::fake([TeamDashboardUpdated::class]);
        $service->confirm($recipient, $id, $this->codes['recipient']);
        $this->assertRefreshAudience([$owner->id, $recipient->id, $other->id]);
    }

    public function test_ownership_expiry_notifies_only_participants_once(): void
    {
        [$owner, $recipient, $team] = $this->fixture();
        $id = app(TeamOwnershipTransfer::class)->issue($owner, $recipient, $team);
        DB::table('team_ownership_transfers')->where('id', $id)->update(['expires_at' => now()->subSecond()]);
        Event::fake([TeamDashboardUpdated::class]);
        $this->assertSame(1, app(TeamMembershipExpiry::class)->expireOwnershipTransfers());
        $this->assertRefreshAudience([$owner->id, $recipient->id]);
        Event::fake([TeamDashboardUpdated::class]);
        $this->assertSame(0, app(TeamMembershipExpiry::class)->expireOwnershipTransfers());
        Event::assertNotDispatched(TeamDashboardUpdated::class);
    }

    private function assertRefreshAudience(array $ids): void
    {
        $actual = Event::dispatched(TeamDashboardUpdated::class)
            ->flatMap(fn ($args) => array_map(fn ($channel) => $channel->name, $args[0]->broadcastOn()))
            ->unique()->sort()->values()->all();
        $expected = array_map(fn ($id) => 'private-App.Models.User.'.$id, $ids);
        sort($expected);
        $this->assertSame($expected, $actual);
    }
}

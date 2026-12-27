<?php

namespace Tests\Feature;

use App\Events\TeamDashboardUpdated;
use Illuminate\Support\Facades\Event;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\Finance\TeamMembershipTariff;
use App\Services\Team\TeamMembershipService;
use App\Services\Team\TeamMembershipTransfer;
use App\Services\Team\TeamRosterLocks;
use App\Services\Team\TeamSettings;
use App\Services\Team\TeamTransferSms;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamMembershipTransferTest extends TestCase
{
    use DatabaseTransactions;

    private string $code;

    private function fixture(): array
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        DB::table('users')->where('id', $member->id)->update(['phone_verified_at' => now()]);
        $member->refresh();
        $source = Team::factory()->for($owner, 'owner')->create();
        $target = Team::factory()->for($source->game)->for($owner, 'owner')->create();
        $source->members()->attach([$owner->id, $member->id], ['game_id' => $source->game_id]);
        app(TeamMembershipService::class)->configure($owner, $target, 'open');
        $this->mock(TeamTransferSms::class, function ($mock) use ($member) {
            $mock->shouldReceive('send')->once()->with((string) $member->phone, \Mockery::on(function ($code) {
                $this->code = $code;

                return preg_match('/^\d{6}$/D', $code) === 1;
            }));
        });

        return [$member, $source, $target];
    }

    public function test_paid_transfer_http_binds_quote_to_session_and_requires_final_consent(): void
    {
        [$member, $source, $target] = $this->fixture();
        config(['teams.dashboard_enabled'=>true]);
        $member->wallet = 500000;
        $member->saveQuietly();
        $quote = app(TeamMembershipTariff::class)->configure($target->owner,$target,100000,0);
        $this->actingAs($member)->post(route('dashboard.teams.transfer.issue'), [
            'target'=>$target->public_id,'acknowledge'=>1,'confirm_payment'=>1,
            'amount'=>100000,'revision'=>$quote['revision_id'],
        ])->assertRedirect(route('dashboard.teams.transfer.index'));
        $id = DB::table('team_membership_transfers')->where('user_id',$member->id)->value('id');
        $this->assertSame(500000,(int) $member->fresh()->wallet);
        $payload = ['transfer_id'=>$id,'code'=>$this->code];
        $this->postJson(route('dashboard.teams.transfer.confirm'),$payload)->assertUnprocessable();
        $this->assertSame(500000,(int) $member->fresh()->wallet);
        $this->post(route('dashboard.teams.transfer.confirm'),$payload+['confirm_payment'=>1])
            ->assertRedirect(route('dashboard.teams.index'));
        $this->assertSame(400000,(int) $member->fresh()->wallet);
        $this->assertDatabaseHas('team_memberships',['team_id'=>$target->id,'user_id'=>$member->id]);
        $this->assertDatabaseMissing('team_memberships',['team_id'=>$source->id,'user_id'=>$member->id]);
        $this->assertDatabaseCount('team_membership_periods',1);
    }

    public function test_transfer_is_atomic_and_code_is_single_use(): void
    {
        [$member, $source, $target] = $this->fixture();
        $service = app(TeamMembershipTransfer::class);
        $id = $service->issue($member, $source, $target);
        $row = DB::table('team_membership_transfers')->find($id);
        $this->assertNotSame($this->code, $row->code_digest);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $source->id, 'user_id' => $member->id]);
        $service->confirm($member, $id, $this->code);
        $this->assertDatabaseMissing('team_memberships', ['team_id' => $source->id, 'user_id' => $member->id]);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $target->id, 'user_id' => $member->id]);
        $this->assertDatabaseHas('team_membership_transfers', ['id' => $id, 'status' => 'completed', 'code_digest' => null]);
        $this->assertDatabaseHas('team_membership_events', ['team_id' => $source->id, 'event' => 'transferred_out']);
        $this->assertDatabaseHas('team_membership_events', ['team_id' => $target->id, 'event' => 'transferred_in']);
        $this->expectException(ValidationException::class);
        $service->confirm($member, $id, $this->code);
    }

    public function test_wrong_codes_are_committed_and_lock_the_challenge(): void
    {
        [$member, $source, $target] = $this->fixture();
        $service = app(TeamMembershipTransfer::class);
        $id = $service->issue($member, $source, $target);
        for ($i = 1; $i <= 5; $i++) {
            try {
                $service->confirm($member, $id, '000000');
                $this->fail('Wrong code accepted.');
            } catch (ValidationException $exception) {
                $this->assertDatabaseHas('team_membership_transfers', ['id' => $id, 'attempts' => $i]);
            }
        }
        $this->assertDatabaseHas('team_membership_transfers', ['id' => $id, 'status' => 'locked', 'code_digest' => null]);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $source->id, 'user_id' => $member->id]);
        $this->expectException(ValidationException::class);
        $service->confirm($member, $id, $this->code);
    }

    public function test_other_user_cannot_confirm_and_expired_code_cannot_transfer(): void
    {
        [$member, $source, $target] = $this->fixture();
        $service = app(TeamMembershipTransfer::class);
        $id = $service->issue($member, $source, $target);
        try {
            $service->confirm(User::findOrFail(Seeded::VERIFIED_ID), $id, $this->code);
            $this->fail('Other user accepted.');
        } catch (AuthorizationException $exception) {
            $this->assertDatabaseHas('team_membership_transfers', ['id' => $id, 'attempts' => 0]);
        }
        DB::table('team_membership_transfers')->where('id', $id)->update(['expires_at' => now()->subSecond()]);
        try {
            $service->confirm($member, $id, $this->code);
            $this->fail('Expired code accepted.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseHas('team_membership_transfers', ['id' => $id, 'status' => 'expired']);
            $this->assertDatabaseHas('team_memberships', ['team_id' => $source->id, 'user_id' => $member->id]);
        }
    }

    public function test_roster_lock_acquired_after_issue_preserves_original_membership(): void
    {
        [$member, $source, $target] = $this->fixture();
        $service = app(TeamMembershipTransfer::class);
        $id = $service->issue($member, $source, $target);
        app(TeamRosterLocks::class)->acquire($member, $source, 'official:transfer');
        try {
            $service->confirm($member, $id, $this->code);
            $this->fail('Roster lock bypassed.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseHas('team_memberships', ['team_id' => $source->id, 'user_id' => $member->id]);
            $this->assertDatabaseMissing('team_memberships', ['team_id' => $target->id, 'user_id' => $member->id]);
            $this->assertDatabaseHas('team_membership_transfers', ['id' => $id, 'status' => 'pending']);
        }
    }

    public function test_capacity_and_resend_limit_are_rechecked(): void
    {
        [$member, $source, $target] = $this->fixture();
        $service = app(TeamMembershipTransfer::class);
        $id = $service->issue($member, $source, $target);
        try {
            $service->issue($member, $source, $target);
            $this->fail('Immediate resend accepted.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseCount('team_membership_transfers', 1);
        }
        app(TeamSettings::class)->setGameOverrides(User::findOrFail(Seeded::GOD_ID), $target->game, ['max_members' => 1]);
        $target->members()->attach(Seeded::VERIFIED_ID, ['game_id' => $target->game_id]);
        try {
            $service->confirm($member, $id, $this->code);
            $this->fail('Full team accepted.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseHas('team_memberships', ['team_id' => $source->id, 'user_id' => $member->id]);
        }
    }

    public function test_realtime_transfer_is_private_until_membership_changes(): void
    {
        [$member, $source, $target] = $this->fixture();
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $target->members()->attach($other->id, ['game_id' => $target->game_id]);
        Event::fake([TeamDashboardUpdated::class]);
        $service = app(TeamMembershipTransfer::class);
        $id = $service->issue($member, $source, $target);
        $this->assertRefreshAudience([$member->id]);

        Event::fake([TeamDashboardUpdated::class]);
        try {
            $service->confirm($member, $id, '000000');
            $this->fail('Invalid code accepted.');
        } catch (ValidationException $exception) {
            $this->assertRefreshAudience([$member->id]);
        }

        Event::fake([TeamDashboardUpdated::class]);
        $service->confirm($member, $id, $this->code);
        $this->assertRefreshAudience([$member->id, $source->owner_id, $other->id]);
    }

    public function test_rolled_back_transfer_does_not_publish_refresh(): void
    {
        [$member, $source, $target] = $this->fixture();
        $service = app(TeamMembershipTransfer::class);
        $id = $service->issue($member, $source, $target);
        app(TeamRosterLocks::class)->acquire($member, $source, 'official:realtime');
        Event::fake([TeamDashboardUpdated::class]);
        try {
            $service->confirm($member, $id, $this->code);
            $this->fail('Roster lock bypassed.');
        } catch (ValidationException $exception) {
            Event::assertNotDispatched(TeamDashboardUpdated::class);
        }
    }

    public function test_paid_transfer_debits_once_and_preserves_source_payment_history(): void
    {
        [$member, $source, $target] = $this->fixture();
        $member->wallet = 500000;
        $member->saveQuietly();
        $tariffs = app(TeamMembershipTariff::class);
        $sourceQuote = $tariffs->configure($source->owner, $source, 100000, 0);
        $sourcePeriod = app(\App\Services\Team\Finance\TeamMembershipPeriod::class)
            ->purchase($member, $source, $sourceQuote['revision_id'], 100000, 0, 'source-period');
        $quote = $tariffs->configure($target->owner, $target, 200000, 0);
        $service = app(TeamMembershipTransfer::class);
        $id = $service->issuePaid($member, $source, $target, $quote['revision_id'], 200000);
        try {
            $service->confirm($member, $id, $this->code);
            $this->fail('Paid challenge accepted as free.');
        } catch (ValidationException $exception) {
            $this->assertSame(400000, (int) $member->fresh()->wallet);
        }
        $service->confirmPaid($member, $id, $this->code, $quote['revision_id'], 200000);
        $this->assertSame(200000, (int) $member->fresh()->wallet);
        $this->assertDatabaseMissing('team_memberships', ['team_id' => $source->id, 'user_id' => $member->id]);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $target->id, 'user_id' => $member->id]);
        $this->assertEquals($sourcePeriod, DB::table('team_membership_periods')->find($sourcePeriod->id));
        $this->assertDatabaseHas('team_membership_periods', ['team_id' => $target->id, 'user_id' => $member->id, 'amount' => 200000, 'operation_key' => 'transfer-'.$id]);
        $this->assertDatabaseHas('team_wallets', ['team_id' => $source->id, 'available' => 100000]);
        $this->assertDatabaseHas('team_wallets', ['team_id' => $target->id, 'available' => 200000]);
        try {
            $service->confirmPaid($member, $id, $this->code, $quote['revision_id'], 200000);
            $this->fail('Completed paid transfer replayed.');
        } catch (ValidationException $exception) {
            $this->assertSame(200000, (int) $member->fresh()->wallet);
            $this->assertDatabaseCount('team_membership_periods', 2);
        }
    }

    public function test_paid_transfer_failure_preserves_membership_and_challenge(): void
    {
        [$member, $source, $target] = $this->fixture();
        $member->wallet = 99999;
        $member->saveQuietly();
        $tariffs = app(TeamMembershipTariff::class);
        $quote = $tariffs->configure($target->owner, $target, 100000, 0);
        $service = app(TeamMembershipTransfer::class);
        $id = $service->issuePaid($member, $source, $target, $quote['revision_id'], 100000);
        try {
            $service->confirmPaid($member, $id, $this->code, $quote['revision_id'], 100000);
            $this->fail('Insufficient funds accepted.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseHas('team_memberships', ['team_id' => $source->id, 'user_id' => $member->id]);
            $this->assertDatabaseMissing('team_memberships', ['team_id' => $target->id, 'user_id' => $member->id]);
            $this->assertDatabaseHas('team_membership_transfers', ['id' => $id, 'status' => 'pending']);
            $this->assertDatabaseCount('team_membership_periods', 0);
            $this->assertSame(99999, (int) $member->fresh()->wallet);
        }
        $member->wallet = 500000;
        $member->saveQuietly();
        $new = $tariffs->configure($target->owner, $target, 200000, $quote['revision_id']);
        foreach ([
            fn () => $service->confirmPaid($member, $id, $this->code, $quote['revision_id'], 100000),
            fn () => $service->confirmPaid($member, $id, $this->code, $new['revision_id'], 200000),
        ] as $invalid) {
            try {
                $invalid();
                $this->fail('Changed tariff accepted with original OTP.');
            } catch (ValidationException $exception) {
                $this->assertDatabaseHas('team_memberships', ['team_id' => $source->id, 'user_id' => $member->id]);
                $this->assertDatabaseMissing('team_memberships', ['team_id' => $target->id, 'user_id' => $member->id]);
                $this->assertSame(500000, (int) $member->fresh()->wallet);
                $this->assertDatabaseCount('team_membership_periods', 0);
            }
        }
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

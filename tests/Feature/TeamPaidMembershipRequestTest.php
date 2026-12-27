<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Services\Team\Finance\TeamMembershipTariff;
use App\Services\Team\TeamMembershipExpiry;
use App\Services\Team\TeamMembershipService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamPaidMembershipRequestTest extends TestCase
{
    use DatabaseTransactions;

    private function paidTeam(string $mode): array
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $member->wallet = 500000;
        $member->saveQuietly();
        $team = Team::factory()->for($owner, 'owner')->create();
        app(TeamMembershipService::class)->configure($owner, $team, $mode);
        $quote = app(TeamMembershipTariff::class)->configure($owner, $team, 100000, 0);

        return [$owner, $member, $team, $quote['revision_id']];
    }

    public function test_paid_approval_with_existing_membership_grants_transfer_consent_without_debit(): void
    {
        [$owner,$member,$team,$revision] = $this->paidTeam('approval');
        $source = Team::factory()->for($team->game)->for($owner,'owner')->create();
        $source->members()->attach($member->id,['game_id'=>$source->game_id]);
        $service = app(TeamMembershipService::class);
        $id = $service->request($member,$team);
        $service->approvePaidRequest($owner,$id);
        $this->assertDatabaseHas('team_membership_requests',['id'=>$id,'status'=>'transfer_ready']);
        $this->assertDatabaseHas('team_memberships',['team_id'=>$source->id,'user_id'=>$member->id]);
        $this->assertDatabaseMissing('team_memberships',['team_id'=>$team->id,'user_id'=>$member->id]);
        $this->assertSame(500000,(int) $member->fresh()->wallet);
        $this->assertDatabaseCount('team_membership_periods',0);
    }

    public function test_invitation_payment_is_recipient_only_and_replays_original_period(): void
    {
        [$owner, $member, $team, $revision] = $this->paidTeam('invite');
        $service = app(TeamMembershipService::class);
        $id = $service->invite($owner, $member, $team);
        try {
            $service->acceptPaidRequest($owner, $id, $revision, 100000, 'invite-1');
            $this->fail('Owner consented to another member payment.');
        } catch (AuthorizationException $exception) {
            $this->assertSame(500000, (int) $member->fresh()->wallet);
        }

        $period = $service->acceptPaidRequest($member, $id, $revision, 100000, 'invite-1');
        $this->assertDatabaseHas('team_membership_requests', ['id' => $id, 'status' => 'accepted']);
        $this->assertDatabaseHas('team_memberships', ['id' => $period->membership_id, 'user_id' => $member->id]);
        $this->assertDatabaseHas('team_wallets', ['team_id' => $team->id, 'available' => 100000]);
        app(TeamMembershipTariff::class)->configure($owner, $team, 200000, $revision);
        $this->assertEquals($period, $service->acceptPaidRequest($member, $id, $revision, 100000, 'invite-1'));
        $this->assertSame(400000, (int) $member->fresh()->wallet);
        $this->assertDatabaseCount('team_membership_periods', 1);
        $this->assertSame(1, DB::table('team_membership_events')->where('request_id', $id)->where('event', 'payment_accepted')->count());
        $this->expectException(ValidationException::class);
        $service->acceptPaidRequest($member, $id, $revision, 100000, 'different-key');
    }

    public function test_request_approval_never_debits_and_changed_quote_requires_fresh_consent(): void
    {
        [$owner, $member, $team, $revision] = $this->paidTeam('approval');
        $service = app(TeamMembershipService::class);
        $id = $service->request($member, $team);
        try {
            $service->acceptPaidRequest($member, $id, $revision, 100000, 'request-1');
            $this->fail('Unapproved request accepted.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseCount('team_membership_periods', 0);
        }
        try {
            $service->approvePaidRequest($member, $id);
            $this->fail('Applicant approved own request.');
        } catch (AuthorizationException $exception) {
            $this->assertSame(500000, (int) $member->fresh()->wallet);
        }
        $service->approvePaidRequest($owner, $id);
        $service->approvePaidRequest($owner, $id);
        $this->assertSame(1, DB::table('team_membership_events')->where('request_id', $id)->where('event', 'payment_approved')->count());
        $this->assertDatabaseHas('team_membership_requests', ['id' => $id, 'status' => 'pending']);
        $this->assertDatabaseMissing('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id]);
        $this->assertSame(500000, (int) $member->fresh()->wallet);
        $new = app(TeamMembershipTariff::class)->configure($owner, $team, 200000, $revision);
        try {
            $service->acceptPaidRequest($member, $id, $revision, 100000, 'request-1');
            $this->fail('Outdated quote accepted.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseHas('team_membership_requests', ['id' => $id, 'status' => 'pending']);
            $this->assertDatabaseMissing('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id]);
            $this->assertSame(500000, (int) $member->fresh()->wallet);
        }
        $period = $service->acceptPaidRequest($member, $id, $new['revision_id'], 200000, 'request-1');
        $this->assertSame(200000, (int) $period->amount);
        $this->assertSame(300000, (int) $member->fresh()->wallet);
        $this->assertDatabaseHas('team_membership_requests', ['id' => $id, 'status' => 'accepted']);
    }

    public function test_failed_payment_keeps_invitation_pending_and_expiry_prevents_retry(): void
    {
        [$owner, $member, $team, $revision] = $this->paidTeam('invite');
        $service = app(TeamMembershipService::class);
        $id = $service->invite($owner, $member, $team);
        $member->wallet = 99999;
        $member->saveQuietly();
        try {
            $service->acceptPaidRequest($member, $id, $revision, 100000, 'invite-1');
            $this->fail('Insufficient funds accepted.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseHas('team_membership_requests', ['id' => $id, 'status' => 'pending']);
            $this->assertDatabaseMissing('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id]);
            $this->assertSame(99999, (int) $member->fresh()->wallet);
        }
        DB::table('team_membership_requests')->where('id', $id)->update(['expires_at' => now()->subDay()]);
        app(TeamMembershipExpiry::class)->run();
        $this->assertDatabaseHas('team_membership_requests', ['id' => $id, 'status' => 'expired']);
        $member->wallet = 500000;
        $member->saveQuietly();
        try {
            $service->acceptPaidRequest($member, $id, $revision, 100000, 'invite-1');
            $this->fail('Expired invitation accepted.');
        } catch (ValidationException $exception) {
            $this->assertSame(500000, (int) $member->fresh()->wallet);
            $this->assertDatabaseCount('team_membership_periods', 0);
            $this->assertDatabaseMissing('team_wallets', ['team_id' => $team->id]);
        }
    }

    public function test_approved_request_can_be_rejected_and_cannot_charge_after_rejection(): void
    {
        [$owner, $member, $team, $revision] = $this->paidTeam('approval');
        $service = app(TeamMembershipService::class);
        $id = $service->request($member, $team);
        $service->approvePaidRequest($owner, $id);
        $service->resolve($owner, $id, false);
        try {
            $service->acceptPaidRequest($member, $id, $revision, 100000, 'request-1');
            $this->fail('Rejected request accepted.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseHas('team_membership_requests', ['id' => $id, 'status' => 'rejected']);
            $this->assertSame(500000, (int) $member->fresh()->wallet);
            $this->assertDatabaseCount('team_membership_periods', 0);
        }
    }

    public function test_paid_request_methods_work_in_production(): void
    {
        [$owner, $member, $team, $revision] = $this->paidTeam('approval');
        $service = app(TeamMembershipService::class);
        $id = $service->request($member, $team);
        $environment = app()->environment();
        $this->app->instance('env', 'production');
        try {
            $service->approvePaidRequest($owner, $id);
            $service->acceptPaidRequest($member, $id, $revision, 100000, 'request-1');
            $this->assertDatabaseHas('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id]);
            $this->assertDatabaseCount('team_membership_periods', 1);
            $this->assertSame(400000, (int) $member->fresh()->wallet);
        } finally {
            $this->app->instance('env', $environment);
        }
    }
}

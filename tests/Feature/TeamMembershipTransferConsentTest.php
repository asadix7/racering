<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamMembershipExpiry;
use App\Services\Team\TeamMembershipService;
use App\Services\Team\TeamMembershipTransfer;
use App\Services\Team\TeamTransferSms;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamMembershipTransferConsentTest extends TestCase
{
    use DatabaseTransactions;

    private string $code;

    private function fixture(string $mode, bool $send = true): array
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        DB::table('users')->where('id', $member->id)->update(['phone_verified_at' => now()]);
        $member->refresh();
        $source = Team::factory()->for($owner, 'owner')->create();
        $target = Team::factory()->for($source->game)->for($owner, 'owner')->create();
        $source->members()->attach([$owner->id, $member->id], ['game_id' => $source->game_id]);
        app(TeamMembershipService::class)->configure($owner, $target, $mode);
        $this->mock(TeamTransferSms::class, function ($mock) use ($member, $send) {
            if (!$send) {
                $mock->shouldNotReceive('send');

                return;
            }
            $mock->shouldReceive('send')->once()->with((string) $member->phone, \Mockery::on(function ($code) {
                $this->code = $code;

                return preg_match('/^\d{6}$/D', $code) === 1;
            }));
        });

        return [$owner, $member, $source, $target];
    }

    public function test_invitation_consent_requires_otp_and_is_consumed_atomically(): void
    {
        [$owner, $member, $source, $target] = $this->fixture('invite');
        $memberships = app(TeamMembershipService::class);
        $request = $memberships->invite($owner, $member, $target);
        $memberships->resolve($member, $request, true);
        $this->assertDatabaseHas('team_membership_requests', ['id' => $request, 'status' => 'transfer_ready']);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $source->id, 'user_id' => $member->id]);
        $transfer = app(TeamMembershipTransfer::class);
        $id = $transfer->issue($member, $source, $target, $request);
        $transfer->confirm($member, $id, $this->code);
        $this->assertDatabaseHas('team_membership_requests', ['id' => $request, 'status' => 'accepted']);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $target->id, 'user_id' => $member->id]);
        $this->assertDatabaseMissing('team_memberships', ['team_id' => $source->id, 'user_id' => $member->id]);
        $this->assertDatabaseHas('team_membership_transfers', ['id' => $id, 'request_id' => $request, 'status' => 'completed']);
    }

    public function test_approval_does_not_move_member_until_otp(): void
    {
        [$owner, $member, $source, $target] = $this->fixture('approval');
        $memberships = app(TeamMembershipService::class);
        $request = $memberships->request($member, $target);
        $memberships->resolve($owner, $request, true);
        $this->assertDatabaseMissing('team_memberships', ['team_id' => $target->id, 'user_id' => $member->id]);
        $transfer = app(TeamMembershipTransfer::class);
        $id = $transfer->issue($member, $source, $target, $request);
        $transfer->confirm($member, $id, $this->code);
        $this->assertDatabaseHas('team_membership_events', ['request_id' => $request, 'event' => 'transferred_in']);
    }

    public function test_pending_invitation_is_not_destination_consent(): void
    {
        [$owner, $member, $source, $target] = $this->fixture('invite', false);
        $request = app(TeamMembershipService::class)->invite($owner, $member, $target);
        $this->expectException(ValidationException::class);
        app(TeamMembershipTransfer::class)->issue($member, $source, $target, $request);
    }

    public function test_expired_consent_preserves_source_even_with_correct_otp(): void
    {
        [$owner, $member, $source, $target] = $this->fixture('approval');
        $memberships = app(TeamMembershipService::class);
        $request = $memberships->request($member, $target);
        $memberships->resolve($owner, $request, true);
        $transfer = app(TeamMembershipTransfer::class);
        $id = $transfer->issue($member, $source, $target, $request);
        DB::table('team_membership_requests')->where('id', $request)->update(['expires_at' => now()->subSecond()]);
        try {
            $transfer->confirm($member, $id, $this->code);
            $this->fail('Expired consent accepted.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseHas('team_memberships', ['team_id' => $source->id, 'user_id' => $member->id]);
            $this->assertDatabaseMissing('team_memberships', ['team_id' => $target->id, 'user_id' => $member->id]);
        }
        $this->artisan('teams:expire-membership-requests')->assertExitCode(0);
        $this->assertDatabaseHas('team_membership_requests', ['id' => $request, 'status' => 'expired']);
    }

    public function test_scheduler_clears_expired_challenge_digest_once(): void
    {
        [, $member, $source, $target] = $this->fixture('open');
        $id = app(TeamMembershipTransfer::class)->issue($member, $source, $target);
        DB::table('team_membership_transfers')->where('id', $id)->update(['expires_at' => now()->subSecond()]);
        $this->artisan('teams:expire-membership-requests')->assertExitCode(0);
        $this->assertDatabaseHas('team_membership_transfers', ['id' => $id, 'status' => 'expired', 'code_digest' => null]);
        $this->assertSame(0, app(TeamMembershipExpiry::class)->expireTransfers());
        $this->assertDatabaseHas('team_memberships', ['team_id' => $source->id, 'user_id' => $member->id]);
    }

    public function test_last_member_preview_blocks_sms_and_preserves_invitation(): void
    {
        $this->withoutVite(); // Backend suite does not build frontend assets; browser suite covers real assets.
        [$owner, $member, $source, $target] = $this->fixture('invite', false);
        config(['teams.dashboard_enabled' => true]);
        $memberships = app(TeamMembershipService::class);
        $request = $memberships->invite($owner, $member, $target);
        $memberships->resolve($member, $request, true);
        $source->members()->detach($owner->id);
        $url = route('dashboard.teams.transfer.index', ['consent' => $request]);
        $this->actingAs($member)->get($url)->assertOk()
            ->assertSee(TeamMembershipTransfer::LAST_MEMBER_MESSAGE)
            ->assertSee('مشاهده تیم مبدأ')->assertDontSee('ارسال کد پیامکی');
        $this->from($url)->post(route('dashboard.teams.transfer.issue'), [
            'consent' => $request, 'target' => $target->public_id, 'acknowledge' => 1,
        ])->assertRedirect($url)->assertSessionHasErrors(['transfer' => TeamMembershipTransfer::LAST_MEMBER_MESSAGE]);
        $this->assertDatabaseMissing('team_membership_transfers', ['user_id' => $member->id]);
        $this->assertDatabaseHas('team_membership_requests', ['id' => $request, 'status' => 'transfer_ready']);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $source->id, 'user_id' => $member->id]);
    }

    public function test_becoming_last_member_after_issue_blocks_confirmation(): void
    {
        [$owner, $member, $source, $target] = $this->fixture('open');
        $service = app(TeamMembershipTransfer::class);
        $id = $service->issue($member, $source, $target);
        $source->members()->detach($owner->id);
        try {
            $service->confirm($member, $id, $this->code);
            $this->fail('Last member transferred.');
        } catch (ValidationException $exception) {
            $this->assertSame(TeamMembershipTransfer::LAST_MEMBER_MESSAGE, $exception->errors()['transfer'][0]);
        }
        $this->assertDatabaseHas('team_memberships', ['team_id' => $source->id, 'user_id' => $member->id]);
        $this->assertDatabaseMissing('team_memberships', ['team_id' => $target->id, 'user_id' => $member->id]);
        $this->assertDatabaseHas('team_membership_transfers', ['id' => $id, 'status' => 'pending']);
    }
}

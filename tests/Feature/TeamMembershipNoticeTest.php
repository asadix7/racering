<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Notifications\Team\TeamMembershipNotice;
use App\Services\Team\TeamMembershipService;
use App\Services\Team\Finance\TeamMembershipTariff;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamMembershipNoticeTest extends TestCase
{
    use DatabaseTransactions;

    private function countNotice(User $user, string $kind, int $requestId): int
    {
        return $user->notifications()->where('type', TeamMembershipNotice::class)->where('data->kind', $kind)->where('data->request_id', $requestId)->count();
    }

    public function test_invite_rejection_and_request_responses_are_delivered_once(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $service = app(TeamMembershipService::class);
        $invite = $service->invite($owner, $member, $team);
        $service->resolve($member, $invite, false);
        $this->assertSame(1, $this->countNotice($owner, 'invite_rejected', $invite));
        $service->configure($owner, $team, 'approval');
        $request = $service->request($member, $team);
        $this->assertSame(1, $this->countNotice($owner, 'request_received', $request));
        $service->resolve($owner, $request, false);
        $this->assertSame(1, $this->countNotice($member, 'request_rejected', $request));
        $next = $service->request($member, $team);
        $service->resolve($owner, $next, true);
        $this->assertSame(1, $this->countNotice($member, 'request_accepted', $next));
        $this->assertSame(1, $this->countNotice($owner, 'request_received', $request));
        $this->assertSame(1, $this->countNotice($owner, 'request_received', $next));
        $this->assertDatabaseHas('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id]);
    }

    public function test_rollback_removes_notice_and_failed_paid_acceptance_is_silent(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $service = app(TeamMembershipService::class);
        DB::beginTransaction();
        try {
            $rolledBackId = $service->invite($owner, $member, $team);
            $this->assertSame(1, $this->countNotice($member, 'invite_received', $rolledBackId));
        } finally {
            DB::rollBack();
        }
        $this->assertSame(0, $this->countNotice($member, 'invite_received', $rolledBackId));
        $this->assertDatabaseMissing('team_membership_requests', ['team_id' => $team->id]);
        $quote = app(TeamMembershipTariff::class)->configure($owner, $team, 100000, 0);
        $member->forceFill(['wallet' => 99999])->saveQuietly();
        $id = $service->invite($owner, $member, $team);
        try {
            $service->acceptPaidRequest($member, $id, $quote['revision_id'], 100000, 'invite-failed');
            $this->fail('Insufficient funds accepted.');
        } catch (ValidationException $exception) {
            $this->assertSame(0, $this->countNotice($owner, 'invite_accepted', $id));
        }
        $member->forceFill(['wallet' => 500000])->saveQuietly();
        $service->acceptPaidRequest($member, $id, $quote['revision_id'], 100000, 'invite-paid');
        $service->acceptPaidRequest($member, $id, $quote['revision_id'], 100000, 'invite-paid');
        $this->assertSame(1, $this->countNotice($owner, 'invite_accepted', $id));
        $this->assertSame(1, $this->countNotice($member, 'invite_received', $id));
    }

    public function test_transfer_consent_does_not_claim_membership_completed(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $source = Team::factory()->for($team->game)->create();
        $source->members()->attach($member->id, ['game_id' => $team->game_id]);
        $service = app(TeamMembershipService::class);
        $id = $service->invite($owner, $member, $team);
        $service->resolve($member, $id, true);
        $this->assertSame(1, $this->countNotice($owner, 'invite_transfer_ready', $id));
        $this->assertSame(0, $this->countNotice($owner, 'invite_accepted', $id));
        $this->assertDatabaseHas('team_membership_requests', ['id' => $id, 'status' => 'transfer_ready']);
        $this->assertDatabaseMissing('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id]);
    }
}

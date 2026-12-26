<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Notifications\Team\TeamMembershipFinanceNotice;
use App\Services\Team\Finance\TeamMembershipPeriod;
use App\Services\Team\Finance\TeamMembershipTariff;
use App\Services\Team\TeamMembershipService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamMembershipFinanceNotificationTest extends TestCase
{
    use DatabaseTransactions;

    private function notices(User $user, string $kind): int
    {
        return $user->notifications()->where('type', TeamMembershipFinanceNotice::class)
            ->where('data->kind', $kind)->count();
    }

    public function test_tariff_notices_are_member_only_and_noop_is_silent(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $outsider = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $team->members()->attach($member->id, ['game_id' => $team->game_id]);
        $tariff = app(TeamMembershipTariff::class);
        $quote = $tariff->configure($owner, $team, 100000, 0);
        $tariff->configure($owner, $team, 100000, $quote['revision_id']);
        $this->assertSame(1, $this->notices($member, 'tariff_changed'));
        $this->assertSame(0, $this->notices($outsider, 'tariff_changed'));
        $this->assertContains(TeamMembershipFinanceNotice::class, config('app.dashboard.notificationTypes'));
        $this->assertContains(TeamMembershipFinanceNotice::class, config('app.dashboard.notificationName.مالی'));
    }

    public function test_approval_payment_and_renewal_notices_are_not_duplicated(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $member->wallet = 500000;
        $member->saveQuietly();
        $team = Team::factory()->for($owner, 'owner')->create();
        $service = app(TeamMembershipService::class);
        $service->configure($owner, $team, 'approval');
        $quote = app(TeamMembershipTariff::class)->configure($owner, $team, 100000, 0);
        $id = $service->request($member, $team);
        $service->approvePaidRequest($owner, $id);
        $service->approvePaidRequest($owner, $id);
        $this->assertSame(1, $this->notices($member, 'payment_approved'));
        $this->assertSame(0, $this->notices($member, 'purchased'));
        $first = $service->acceptPaidRequest($member, $id, $quote['revision_id'], 100000, 'request-notice');
        $service->acceptPaidRequest($member, $id, $quote['revision_id'], 100000, 'request-notice');
        $this->assertSame(1, $this->notices($member, 'purchased'));
        $periods = app(TeamMembershipPeriod::class);
        $periods->purchase($member, $team, $quote['revision_id'], 100000, (int) $first->id, 'renew-notice');
        $periods->purchase($member, $team, $quote['revision_id'], 100000, (int) $first->id, 'renew-notice');
        $this->assertSame(1, $this->notices($member, 'renewed'));
        $this->assertSame(300000, (int) $member->fresh()->wallet);
        $this->assertSame(0, $this->notices($owner, 'purchased'));
    }

    public function test_rollback_and_failed_payment_leave_no_success_notice(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $member->wallet = 99999;
        $member->saveQuietly();
        $team = Team::factory()->for($owner, 'owner')->create();
        $service = app(TeamMembershipService::class);
        $service->configure($owner, $team, 'open');
        $quote = app(TeamMembershipTariff::class)->configure($owner, $team, 100000, 0);
        try {
            $service->joinPaid($member, $team, $quote['revision_id'], 100000, 'failed');
            $this->fail('Insufficient funds accepted.');
        } catch (ValidationException $exception) {
            $this->assertSame(0, $this->notices($member, 'purchased'));
        }
        $member->wallet = 500000;
        $member->saveQuietly();
        DB::beginTransaction();
        try {
            $service->joinPaid($member, $team, $quote['revision_id'], 100000, 'rollback');
            $this->assertSame(1, $this->notices($member, 'purchased'));
        } finally {
            DB::rollBack();
        }
        $this->assertSame(0, $this->notices($member, 'purchased'));
        $this->assertSame(500000, (int) $member->fresh()->wallet);
        $this->assertDatabaseMissing('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id]);
    }
}

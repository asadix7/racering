<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Notifications\Team\TeamMembershipFinanceNotice;
use App\Policies\TeamPolicy;
use App\Services\Team\Finance\TeamMembershipLifecycle;
use App\Services\Team\Finance\TeamMembershipPeriod;
use App\Services\Team\Finance\TeamMembershipTariff;
use App\Services\Team\Finance\TeamMembershipValidity;
use App\Services\Team\TeamMembershipService;
use App\Services\Team\TeamRosterLocks;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamMembershipLifecycleTest extends TestCase
{
    use DatabaseTransactions;

    private function fixture(): array
    {
        $this->travelTo(now()->setDate(2028, 1, 1)->setTime(12, 0));
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $member->wallet = 500000;
        $member->saveQuietly();
        $team = Team::factory()->for($owner, 'owner')->create();
        $team->members()->attach($owner->id, ['game_id' => $team->game_id]);
        $service = app(TeamMembershipService::class);
        $service->configure($owner, $team, 'open');
        $quote = app(TeamMembershipTariff::class)->configure($owner, $team, 100000, 0);
        $period = $service->joinPaid($member, $team, $quote['revision_id'], 100000, 'join');
        DB::table('team_memberships')->where('id', $period->membership_id)->update(['may_publish' => true]);
        return [$owner, $member, $team, $quote, $period];
    }

    public function test_grace_restricts_publication_and_renewal_restores_validity(): void
    {
        [$owner, $member, $team, $quote, $period] = $this->fixture();
        $validity = app(TeamMembershipValidity::class);
        $worker = app(TeamMembershipLifecycle::class);
        $this->assertTrue(app(TeamPolicy::class)->publishContent($member, $team));
        $this->travelTo(now()->addYear()->addDay());
        $this->assertSame('grace', $validity->state($team, (int) $member->id));
        $this->assertFalse(app(TeamPolicy::class)->publishContent($member, $team));
        $this->assertTrue(app(TeamPolicy::class)->viewDashboard($member, $team));
        $this->assertSame(1, $worker->run());
        $this->assertSame(0, $worker->run());
        $renewed = app(TeamMembershipPeriod::class)->purchase($member, $team, $quote['revision_id'], 100000, (int) $period->id, 'renew');
        $this->assertSame(now()->toDateTimeString(), $renewed->starts_at);
        $this->assertSame('active', $validity->state($team, (int) $member->id));
        $this->assertTrue(app(TeamPolicy::class)->publishContent($member, $team));
        $this->assertEquals($period, DB::table('team_membership_periods')->find($period->id));
    }

    public function test_deadline_terminates_without_refund_or_roster_unlock(): void
    {
        [$owner, $member, $team, $quote, $period] = $this->fixture();
        app(TeamRosterLocks::class)->acquire($member, $team, 'official:expiry');
        $this->travelTo(now()->addYear()->addDays(7));
        $worker = app(TeamMembershipLifecycle::class);
        $this->assertSame('expired', app(TeamMembershipValidity::class)->state($team, (int) $member->id));
        $this->assertSame(1, $worker->run());
        $this->assertSame(0, $worker->run());
        $this->assertDatabaseMissing('team_memberships', ['id' => $period->membership_id]);
        $this->assertEquals($period, DB::table('team_membership_periods')->find($period->id));
        $this->assertSame(400000, (int) $member->fresh()->wallet);
        $this->assertSame(1, $member->notifications()->where('type', TeamMembershipFinanceNotice::class)
            ->where('data->kind', 'membership_expired')->count());
        try {
            app(TeamRosterLocks::class)->assertMayJoin($member, Team::factory()->for($team->game)->for($owner, 'owner')->create());
            $this->fail('Official roster lock lost on expiry.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }
    }

    public function test_free_transition_preserves_paid_period_and_never_charges_automatically(): void
    {
        [$owner, $member, $team, $quote, $period] = $this->fixture();
        $tariffs = app(TeamMembershipTariff::class);
        $free = $tariffs->configure($owner, $team, 0, $quote['revision_id']);
        $this->travelTo(now()->addYear());
        $worker = app(TeamMembershipLifecycle::class);
        $this->assertSame(1, $worker->run());
        $this->assertSame(0, $worker->run());
        $tariffs->configure($owner, $team, 200000, $free['revision_id']);
        $this->travelTo(now()->addDays(10));
        $this->assertSame('active', app(TeamMembershipValidity::class)->state($team, (int) $member->id));
        $this->assertDatabaseHas('team_memberships', ['id' => $period->membership_id]);
        $this->assertEquals($period, DB::table('team_membership_periods')->find($period->id));
        $this->assertSame(400000, (int) $member->fresh()->wallet);
        $this->assertSame(0, $worker->run());
    }
}

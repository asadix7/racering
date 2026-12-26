<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Services\Team\Finance\TeamMembershipPeriod;
use App\Services\Team\Finance\TeamMembershipTariff;
use App\Services\Team\TeamMembershipDeparture;
use App\Services\Team\TeamMembershipService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamMembershipRefundTest extends TestCase
{
    use DatabaseTransactions;

    public function test_exceptional_refund_preserves_history_and_original_payer(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $member->wallet = 500000;
        $member->saveQuietly();
        $team = Team::factory()->for($owner, 'owner')->create();
        $team->members()->attach($owner->id, ['game_id' => $team->game_id]);
        $service = app(TeamMembershipService::class);
        $service->configure($owner, $team, 'open');
        $quote = app(TeamMembershipTariff::class)->configure($owner, $team, 100000, 0);
        $period = $service->joinPaid($member, $team, $quote['revision_id'], 100000, 'first');
        $periods = app(TeamMembershipPeriod::class);
        try {
            $periods->refund($owner, $team, (int) $period->id, 50000, 'exception');
            $this->fail('Active membership refund accepted.');
        } catch (ValidationException $exception) {
            $this->assertSame(400000, (int) $member->fresh()->wallet);
        }
        app(TeamMembershipDeparture::class)->leave($member, $team);
        $refund = $periods->refund($owner, $team, (int) $period->id, 50000, 'exception');
        $this->assertEquals($refund, $periods->refund($owner, $team, (int) $period->id, 50000, 'exception'));
        $this->assertSame(450000, (int) $member->fresh()->wallet);
        $this->assertDatabaseHas('team_wallets', ['team_id' => $team->id, 'available' => 50000, 'reserved' => 0]);
        $this->assertEquals($period, DB::table('team_membership_periods')->find($period->id));
        try {
            $periods->refund($owner, $team, (int) $period->id, 100000, 'different');
            $this->fail('Duplicate refund accepted.');
        } catch (ValidationException $exception) {
            $this->assertSame(450000, (int) $member->fresh()->wallet);
        }
    }
}

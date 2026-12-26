<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Services\Team\Finance\TeamMembershipTariff;
use App\Services\Team\TeamSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamMembershipTariffTest extends TestCase
{
    use DatabaseTransactions;

    public function test_tariff_revisions_are_immutable_and_independent_of_other_teams_and_memberships(): void
    {
        $owner = User::findOrFail(Seeded::MEMBER_ID);
        $member = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $other = Team::factory()->for($owner, 'owner')->create();
        $team->members()->attach($member->id, ['game_id' => $team->game_id]);
        $membership = DB::table('team_memberships')->where('team_id', $team->id)->first();
        $tariff = app(TeamMembershipTariff::class);
        $scope = 'teams.membership.tariff.'.$team->id;

        $this->assertSame(['revision_id' => 0, 'amount' => 0], $tariff->quote($team));
        $first = $tariff->configure($owner, $team, 100000, 0);
        $record = DB::table('team_setting_revisions')->find($first['revision_id']);
        $second = $tariff->configure($owner, $team, 2000000, $first['revision_id']);
        $this->assertSame(2000000, $second['amount']);
        $this->assertGreaterThan($first['revision_id'], $second['revision_id']);
        $this->assertSame($second, $tariff->quote($team));
        $this->assertSame($second, $tariff->configure($owner, $team, 2000000, $second['revision_id']));
        $this->assertEquals($record, DB::table('team_setting_revisions')->find($first['revision_id']));
        $this->assertSame(100000, json_decode($record->new_values, true)['annual_fee']);
        $this->assertSame(0, json_decode($record->old_values, true)['annual_fee']);
        $this->assertSame((int) $owner->id, (int) $record->actor_id);
        $this->assertSame(2, DB::table('team_setting_revisions')->where('scope', $scope)->count());
        $this->assertSame(['revision_id' => 0, 'amount' => 0], $tariff->quote($other));

        $free = $tariff->configure($owner, $team, 0, $second['revision_id']);
        $this->assertSame(0, $free['amount']);
        $this->assertGreaterThan($second['revision_id'], $free['revision_id']);
        $this->assertEquals($membership, DB::table('team_memberships')->where('team_id', $team->id)->first());
        $this->assertDatabaseMissing('team_wallets', ['team_id' => $team->id]);
        $this->assertEquals($owner->wallet, $owner->fresh()->wallet);
        $this->assertEquals($member->wallet, $member->fresh()->wallet);
    }

    public function test_invalid_amounts_and_stale_revisions_leave_no_tariff_change(): void
    {
        $owner = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $tariff = app(TeamMembershipTariff::class);
        $scope = 'teams.membership.tariff.'.$team->id;

        foreach ([-1, 99999, 2000001, 100000.5, '100000', true, null] as $amount) {
            try {
                $tariff->configure($owner, $team, $amount, 0);
                $this->fail('Invalid tariff accepted.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('amount', $exception->errors());
                $this->assertSame(0, DB::table('team_setting_revisions')->where('scope', $scope)->count());
            }
        }
        $first = $tariff->configure($owner, $team, 100000, 0);
        foreach ([0, -1, '1', true] as $revision) {
            try {
                $tariff->configure($owner, $team, 200000, $revision);
                $this->fail('Invalid or stale revision accepted.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('revision', $exception->errors());
                $this->assertSame($first, $tariff->quote($team));
                $this->assertSame(1, DB::table('team_setting_revisions')->where('scope', $scope)->count());
            }
        }
    }

    public function test_only_current_owner_can_change_tariff_and_history_survives_ownership_change(): void
    {
        $owner = User::findOrFail(Seeded::MEMBER_ID);
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $admin = User::findOrFail(Seeded::GOD_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $tariff = app(TeamMembershipTariff::class);
        $first = $tariff->configure($owner, $team, 100000, 0);
        foreach ([$other, $admin] as $actor) {
            try {
                $tariff->configure($actor, $team, 200000, $first['revision_id']);
                $this->fail('Non-owner changed tariff.');
            } catch (AuthorizationException $exception) {
                $this->assertSame($first, $tariff->quote($team));
            }
        }

        // Simulate an already completed ownership transfer, including a stale model.
        Team::query()->whereKey($team->id)->update(['owner_id' => $other->id]);
        try {
            $tariff->configure($owner, $team, 200000, $first['revision_id']);
            $this->fail('Former owner changed tariff using stale team data.');
        } catch (AuthorizationException $exception) {
            $this->assertSame($first, $tariff->quote($team));
        }
        $next = $tariff->configure($other, $team->fresh(), 200000, $first['revision_id']);
        $this->assertSame(200000, $next['amount']);
        $this->assertDatabaseHas('team_setting_revisions', ['id' => $first['revision_id'], 'actor_id' => $owner->id]);
        $this->assertDatabaseHas('team_setting_revisions', ['id' => $next['revision_id'], 'actor_id' => $other->id]);
    }

    public function test_configured_limits_apply_to_new_revisions_without_repricing_history(): void
    {
        $owner = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $tariff = app(TeamMembershipTariff::class);
        $first = $tariff->configure($owner, $team, 100000, 0);
        app(TeamSettings::class)->updateDefaults(User::findOrFail(Seeded::GOD_ID), ['annual_fee_min' => 200000]);
        $this->assertSame($first, $tariff->quote($team));

        try {
            $tariff->configure($owner, $team, 150000, $first['revision_id']);
            $this->fail('Updated minimum ignored.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('amount', $exception->errors());
        }
        $next = $tariff->configure($owner, $team, 200000, $first['revision_id']);
        $this->assertSame(200000, $next['amount']);
        $this->assertSame(100000, json_decode(DB::table('team_setting_revisions')->find($first['revision_id'])->new_values, true)['annual_fee']);
    }

    public function test_outer_rollback_preserves_prior_tariff_and_production_is_guarded(): void
    {
        $owner = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $tariff = app(TeamMembershipTariff::class);
        DB::beginTransaction();
        try {
            $tariff->configure($owner, $team, 100000, 0);
            $this->assertSame(100000, $tariff->quote($team)['amount']);
        } finally {
            DB::rollBack();
        }
        $this->assertSame(['revision_id' => 0, 'amount' => 0], $tariff->quote($team));
        $environment = app()->environment();
        $this->app->instance('env', 'production');
        try {
            foreach ([fn () => $tariff->quote($team), fn () => $tariff->configure($owner, $team, 100000, 0)] as $operation) {
                try {
                    $operation();
                    $this->fail('Internal tariff exposed outside testing.');
                } catch (AuthorizationException $exception) {
                    $this->assertNotEmpty($exception->getMessage());
                }
            }
        } finally {
            $this->app->instance('env', $environment);
        }
        $this->assertSame(['revision_id' => 0, 'amount' => 0], $tariff->quote($team));
    }
}

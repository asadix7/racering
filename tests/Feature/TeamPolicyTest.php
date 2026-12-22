<?php

namespace Tests\Feature;

use App\Enums\UserRestrictionType;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamPolicyTest extends TestCase
{
    use DatabaseTransactions;

    public function test_owner_permissions_are_team_scoped_and_do_not_require_pro(): void
    {
        $owner = User::findOrFail(Seeded::MEMBER_ID);
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $foreign = Team::factory()->for($other, 'owner')->create();
        $owner->forceFill(['is_VIP' => 0])->saveQuietly();

        foreach (['view', 'update', 'manageCaptains', 'transferOwnership', 'dissolve'] as $ability) {
            $this->assertTrue(Gate::forUser($owner)->allows($ability, $team), $ability);
            $this->assertFalse(Gate::forUser($owner)->allows($ability, $foreign), $ability);
        }

        foreach (['delete', 'withdraw', 'registerCompetition', 'manageLifecycle'] as $ability) {
            $this->assertFalse(Gate::forUser($owner)->allows($ability, $team), $ability);
        }
    }

    public function test_admin_read_access_does_not_grant_owner_powers(): void
    {
        $team = Team::factory()->for(User::findOrFail(Seeded::MEMBER_ID), 'owner')->create();
        $admin = User::findOrFail(Seeded::GOD_ID);
        $staff = User::findOrFail(Seeded::STAFF_ID);

        $this->assertTrue(Gate::forUser($admin)->allows('view', $team));
        $this->assertTrue(Gate::forUser($admin)->allows('manageSettings', Team::class));
        $this->assertTrue(Gate::forUser($admin)->allows('manageLifecycle', $team));
        $this->assertTrue(Gate::forUser($admin)->allows('dissolve', $team));
        $this->assertFalse(Gate::forUser($staff)->allows('manageLifecycle', $team));
        $this->assertFalse(Gate::forUser($staff)->allows('dissolve', $team));
        $this->assertFalse(Gate::forUser($staff)->allows('manageSettings', Team::class));

        foreach (['update', 'manageCaptains', 'transferOwnership', 'delete', 'withdraw'] as $ability) {
            $this->assertFalse(Gate::forUser($admin)->allows($ability, $team), $ability);
            $this->assertFalse(Gate::forUser($staff)->allows($ability, $team), $ability);
        }

        $this->assertFalse(Gate::forUser(null)->allows('view', $team));
    }

    public function test_blocked_inactive_and_deleted_owners_are_denied(): void
    {
        $owner = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $owner->forceFill(['inactive' => 1])->saveQuietly();
        $this->assertFalse(Gate::forUser($owner)->allows('update', $team));

        $owner->forceFill(['inactive' => 0])->saveQuietly();
        $owner->userRestrictions()->create([
            'restriction_type' => UserRestrictionType::FULL_BLOCK->value,
            'is_active' => true,
        ]);
        $this->assertFalse(Gate::forUser($owner)->allows('update', $team));

        $owner->userRestrictions()->delete();
        $owner->delete();
        $this->assertFalse(Gate::forUser($owner)->allows('update', $team));
    }
}

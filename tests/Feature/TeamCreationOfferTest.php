<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\User;
use App\Services\Team\TeamService;
use App\Services\Team\TeamSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamCreationOfferTest extends TestCase
{
    use DatabaseTransactions;

    public function test_owner_can_create_another_team_without_joining_it(): void
    {
        $service = app(TeamService::class);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $game = Game::factory()->teamsEnabled()->create();
        $first = $service->create($owner, $game, ['name' => 'First']);
        $offer = $service->offerCreation($owner, $member, $game, ['name' => 'Second']);
        $this->assertDatabaseCount('teams', 1);
        $second = $service->resolveCreation($member, $offer, true);
        $this->assertNotNull($second);
        $this->assertEquals($owner->id, $second->owner_id);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $first->id, 'user_id' => $owner->id]);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $second->id, 'user_id' => $member->id]);
        $this->assertDatabaseCount('team_memberships', 2);
        $this->assertDatabaseHas('team_creation_offers', ['id' => $offer, 'status' => 'accepted', 'team_id' => $second->id]);
    }

    public function test_only_recipient_can_resolve_and_rejected_offer_cannot_be_replayed(): void
    {
        $service = app(TeamService::class);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $game = Game::factory()->teamsEnabled()->create();
        $offer = $service->offerCreation($owner, $member, $game, ['name' => 'Proposed']);
        try {
            $service->resolveCreation($owner, $offer, true);
            $this->fail('Consent cannot be delegated.');
        } catch (AuthorizationException $exception) {
            $this->assertDatabaseCount('teams', 0);
        }
        $this->assertNull($service->resolveCreation($member, $offer, false));
        $this->assertDatabaseHas('team_creation_offers', ['id' => $offer, 'status' => 'rejected']);
        $this->expectException(ValidationException::class);
        $service->resolveCreation($member, $offer, true);
    }

    public function test_quota_is_rechecked_when_member_accepts(): void
    {
        $service = app(TeamService::class);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $game = Game::factory()->teamsEnabled()->create();
        $offer = $service->offerCreation($owner, $member, $game, ['name' => 'Proposed']);
        $service->create($owner, $game, ['name' => 'First']);
        app(TeamSettings::class)->setGameOverrides(User::findOrFail(Seeded::GOD_ID), $game, ['max_teams_created' => 1]);
        try {
            $service->resolveCreation($member, $offer, true);
            $this->fail('Quota must be enforced at acceptance.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseCount('teams', 1);
            $this->assertDatabaseCount('team_memberships', 1);
            $this->assertDatabaseHas('team_creation_offers', ['id' => $offer, 'status' => 'pending']);
        }
    }

    public function test_expired_offer_cannot_create_team(): void
    {
        $service = app(TeamService::class);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $game = Game::factory()->teamsEnabled()->create();
        $offer = $service->offerCreation($owner, $member, $game, ['name' => 'Proposed']);
        DB::table('team_creation_offers')->where('id', $offer)->update(['expires_at' => now()->subDay()]);
        $this->expectException(ValidationException::class);
        $service->resolveCreation($member, $offer, true);
    }

    public function test_offer_and_creation_rollback_together(): void
    {
        $service = app(TeamService::class);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $game = Game::factory()->teamsEnabled()->create();
        $offer = $service->offerCreation($owner, $member, $game, ['name' => 'Proposed']);
        DB::beginTransaction();
        try {
            $service->resolveCreation($member, $offer, true);
            $this->assertDatabaseCount('teams', 1);
        } finally {
            DB::rollBack();
        }
        $this->assertDatabaseCount('teams', 0);
        $this->assertDatabaseCount('team_memberships', 0);
        $this->assertDatabaseCount('team_membership_events', 0);
        $this->assertDatabaseHas('team_creation_offers', ['id' => $offer, 'status' => 'pending', 'team_id' => null]);
    }
}

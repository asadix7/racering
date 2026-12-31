<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\User;
use App\Services\Team\TeamService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamCreationOfferTest extends TestCase
{
    use DatabaseTransactions;

    private function legacyOffer(User $owner, User $member, Game $game): int
    {
        return DB::table('team_creation_offers')->insertGetId([
            'owner_id' => $owner->id, 'member_id' => $member->id, 'game_id' => $game->id,
            'attributes' => json_encode(['name' => 'Legacy offer'], JSON_THROW_ON_ERROR),
            'status' => 'pending', 'expires_at' => now()->addDay(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_new_creation_offer_is_disabled_at_service_boundary(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $game = Game::factory()->teamsEnabled()->create();
        try {
            app(TeamService::class)->offerCreation($owner, $member, $game, ['name' => 'Blocked']);
            $this->fail('New offers must not be created.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('offer', $exception->errors());
        }
        $this->assertDatabaseCount('teams', 0);
        $this->assertDatabaseCount('team_creation_offers', 0);
    }

    public function test_legacy_offer_cannot_create_team_but_recipient_can_decline(): void
    {
        $service = app(TeamService::class);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $game = Game::factory()->teamsEnabled()->create();
        $offer = $this->legacyOffer($owner, $member, $game);
        try {
            $service->resolveCreation($owner, $offer, false);
            $this->fail('Only the recipient can decline.');
        } catch (AuthorizationException $exception) {
            $this->assertDatabaseHas('team_creation_offers', ['id' => $offer, 'status' => 'pending']);
        }
        try {
            $service->resolveCreation($member, $offer, true);
            $this->fail('Legacy acceptance must not create a team.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('offer', $exception->errors());
        }
        $this->assertDatabaseCount('teams', 0);
        $this->assertDatabaseHas('team_creation_offers', ['id' => $offer, 'status' => 'pending', 'team_id' => null]);
        $this->assertNull($service->resolveCreation($member, $offer, false));
        $this->assertDatabaseHas('team_creation_offers', ['id' => $offer, 'status' => 'rejected']);
        $this->expectException(ValidationException::class);
        $service->resolveCreation($member, $offer, true);
    }

}

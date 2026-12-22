<?php

namespace Tests\Feature;

use App\Models\Options;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamMembershipService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamMembershipLevelTest extends TestCase
{
    use DatabaseTransactions;

    public function test_level_uses_configured_thresholds_and_rechecks_at_acceptance(): void
    {
        Options::updateOrCreate(['key' => 'levels'], ['value' => json_encode(['expert' => 20, 'beginner' => 0, 'intermediate' => 10])]);
        $team = Team::factory()->create(['owner_id' => Seeded::ORGANIZER_ID]);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $member->rankAction($team->game_id, 10);
        $service = app(TeamMembershipService::class);
        $service->configure($team->owner, $team, 'invite', ['min_level' => 2, 'max_level' => 2]);
        $id = $service->invite($team->owner, $member, $team);
        $member->rankAction($team->game_id, 20);
        try {
            $service->resolve($member, $id, true);
            $this->fail('Level must be rechecked.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseCount('team_memberships', 0);
        }
        $member->rankAction($team->game_id, 10);
        $service->resolve($member, $id, true);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id]);
    }

    public function test_unknown_level_is_rejected(): void
    {
        Options::updateOrCreate(['key' => 'levels'], ['value' => json_encode(['beginner' => 0])]);
        $team = Team::factory()->create(['owner_id' => Seeded::ORGANIZER_ID]);
        $this->expectException(ValidationException::class);
        app(TeamMembershipService::class)->configure($team->owner, $team, 'open', ['min_level' => 2]);
    }
}

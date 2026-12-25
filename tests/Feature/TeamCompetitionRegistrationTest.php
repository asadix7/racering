<?php

namespace Tests\Feature;

use App\Enums\TeamCaptainPermission;
use App\Models\Competition\Competition;
use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use App\Services\Competition\TeamCompetitionRegistration;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamCompetitionRegistrationTest extends TestCase
{
    use DatabaseTransactions;

    private function fixture(): array
    {
        $game = Game::findOrFail(Seeded::GAME_ID);
        $game->forceFill(['teams_enabled' => true, 'publish' => 1])->saveQuietly();
        $owner = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->for($game)->create();
        $competition = Competition::findOrFail(Seeded::COMPETITION_OPEN);
        $competition->participants()->delete();
        $competition->meta()->delete();
        $competition->restrictions()->delete();
        $competition->bans()->delete();
        $competition->forceFill([
            'is_team' => 1, 'is_fake' => 0, 'is_public' => 1, 'publish' => 1,
            'entry_price' => 0, 'status' => 1, 'capacity' => 2, 'game_id' => $game->id,
            'start_at' => now()->addDays(2), 'registration_deadline' => now()->addDay(),
            'end_at' => null, 'team_starter_count' => 2, 'team_reserve_count' => 0,
            'team_refund_percentage' => 100,
        ])->saveQuietly();

        return [$owner, $team, $competition];
    }

    public function test_owner_registers_team_with_numeric_id_and_uuid_participant(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $wallet = $owner->wallet;
        $participant = app(TeamCompetitionRegistration::class)->register($owner, $team, $competition);
        $this->assertTrue(Str::isUuid($participant->id));
        $this->assertSame('Team', $participant->participant_type);
        $this->assertSame((int) $team->id, (int) $participant->participant_id);
        $this->assertTrue($participant->fresh()->participant->is($team));
        $this->assertTrue($participant->fresh()->team->is($team));
        $this->assertNull($participant->user);
        $this->assertNull($participant->unregistered);
        $this->assertSame($team->name, $participant->displayName());
        $this->assertSame(1, (int) $competition->remainingCapacity());
        $this->assertEquals($wallet, $owner->fresh()->wallet);
        $this->expectException(ValidationException::class);
        app(TeamCompetitionRegistration::class)->register($owner, $team, $competition);
    }

    public function test_outsider_cannot_register(): void
    {
        [, $team, $competition] = $this->fixture();
        $this->expectException(AuthorizationException::class);
        app(TeamCompetitionRegistration::class)->register(User::findOrFail(Seeded::VERIFIED_ID), $team, $competition);
    }

    public function test_explicit_captain_permission_is_required(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $captain = User::findOrFail(Seeded::PLAYER_IDS[0]);
        $team->members()->attach($captain->id, [
            'game_id' => $team->game_id, 'captain_priority' => 1,
            'captain_permissions' => json_encode([]),
        ]);
        try {
            app(TeamCompetitionRegistration::class)->register($captain, $team, $competition);
            $this->fail('Unauthorized captain registered.');
        } catch (AuthorizationException) {
            $this->assertSame(0, $competition->participants()->count());
        }
        DB::table('team_memberships')->where('team_id', $team->id)->where('user_id', $captain->id)
            ->update(['captain_permissions' => json_encode([TeamCaptainPermission::RegisterCompetition->value])]);
        $this->assertTrue(app(TeamCompetitionRegistration::class)->register($captain, $team, $competition)->isTeam());
    }

    public function test_paid_closed_individual_and_full_competitions_are_rejected(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        foreach ([
            ['entry_price' => 100], ['registration_deadline' => now()->subMinute()],
            ['is_team' => 0], ['capacity' => 0], ['game_id' => null], ['publish' => 0],
        ] as $invalid) {
            $original = $competition->getRawOriginal();
            $competition->forceFill($invalid)->saveQuietly();
            try {
                app(TeamCompetitionRegistration::class)->register($owner, $team, $competition);
                $this->fail('Invalid competition accepted.');
            } catch (ValidationException) {
                $this->assertSame(0, $competition->participants()->count());
            }
            $competition->forceFill(array_intersect_key($original, $invalid))->saveQuietly();
        }
    }

    public function test_legacy_registration_rejects_team_even_with_stale_competition_instance(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $competition->is_team = 0;
        $this->expectExceptionMessage('ثبت‌نام مسابقات تیمی هنوز فعال نیست.');
        $competition->participateAction($owner);
    }
}

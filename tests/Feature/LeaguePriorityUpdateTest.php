<?php

namespace Tests\Feature;

use App\Enums\CompetitionStatus;
use App\Models\Competition\Competition;
use App\Models\Enums\CompetitionApprovalStatus;
use App\Models\Game;
use App\Models\User;
use App\Services\Competition\CompetitionApprovalService;
use App\Services\WinnerRulesManager;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * An approved edit of a league saves the new tie-break priority.
 * Runs against the configured database inside a rolled-back transaction.
 */
class LeaguePriorityUpdateTest extends TestCase
{
    use DatabaseTransactions;

    public function test_approving_a_league_edit_saves_the_new_priority()
    {
        Notification::fake();
        $owner = $this->makeUser();
        $admin = $this->makeUser();
        $this->actingAs($admin);

        $competition = Competition::forceCreate([
            'user_id' => $owner->id, 'game_id' => Game::query()->value('id'),
            'title' => 'لیگ تست اولویت', 'slug' => 'league-test-' . Str::lower(Str::random(8)),
            'type' => 2, 'publish' => 1, 'is_online' => 1, 'is_public' => 1, 'is_team' => 0, 'want_send_sms' => 0,
            'status' => CompetitionStatus::SIGNING_UP, 'capacity' => 8, 'entry_price' => 0,
            'approval_status' => CompetitionApprovalStatus::APPROVED, 'start_at' => now()->addWeek(),
        ]);
        $competition->meta()->create([
            'key' => 'winnerRules', 'value' => json_encode(['goal_difference' => 2, 'face_to_face_game' => 1]),
        ]);
        $competition->revisions()->create([
            'user_id' => $owner->id,
            'status'  => CompetitionApprovalStatus::PENDING,
            'payload' => [
                'title' => $competition->title, 'description' => 'تست', 'rules' => 'تست',
                'game_id' => $competition->game_id, 'game_type' => 2, 'capacity' => 8, 'entry_price' => 0,
                'start_at' => now()->addWeek()->timestamp, 'registration_deadline' => now()->addDays(6)->timestamp,
                'goal_difference' => '1', 'face_to_face_game' => '2',
            ],
        ]);

        app(CompetitionApprovalService::class)->approve($competition, $admin);

        $this->assertSame(
            'goal_difference',
            app(WinnerRulesManager::class)->getWinnerPriorityRulesFromCompetition($competition->fresh())
        );
    }

    private function makeUser(): User
    {
        $name = 'u' . Str::lower(Str::random(10));

        return User::forceCreate(['username' => $name, 'email' => $name . '@example.test', 'password' => bcrypt('secret')]);
    }
}

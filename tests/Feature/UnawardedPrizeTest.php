<?php

namespace Tests\Feature;

use App\Enums\CompetitionStatus;
use App\Enums\FrozenAssetTypes;
use App\Models\Competition\Competition;
use App\Models\Enums\CompetitionApprovalStatus;
use App\Models\Game;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Prizes of ranks without a participant go back to the organizer, exactly once.
 * Runs against the configured database inside a rolled-back transaction.
 */
class UnawardedPrizeTest extends TestCase
{
    use DatabaseTransactions;

    private const PRIZES = [700000, 600000, 500000, 400000, 300000, 200000, 100000];

    private User $organizer;
    private Competition $competition;
    private array $players = [];

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Event::fake([\App\Events\Competition\SetMedalEvent::class]);

        $this->organizer   = $this->makeUser();
        $this->actingAs($this->organizer); // FrozenAssetsObserver needs a signed-in user
        $this->competition = Competition::forceCreate([
            'user_id' => $this->organizer->id, 'game_id' => Game::query()->value('id'),
            'title' => 'مسابقه تست جایزه', 'slug' => 'prize-test-' . Str::lower(Str::random(8)),
            'type' => 1, 'publish' => 1, 'is_online' => 0, 'is_public' => 1, 'is_team' => 0, 'want_send_sms' => 0,
            'status' => CompetitionStatus::SIGNING_UP, 'capacity' => 8, 'entry_price' => 0,
            'approval_status' => CompetitionApprovalStatus::APPROVED, 'start_at' => now()->subDay(),
        ]);

        $this->competition->meta()->create(['key' => 'Prizes', 'value' => json_encode(array_map(
            fn ($amount) => ['name' => 'جایزه', 'amount' => $amount], self::PRIZES
        ))]);

        $this->organizer->frozenAssets()->create([
            'amount' => array_sum(self::PRIZES), 'type' => FrozenAssetTypes::AS_AWARD,
            'status' => 1, 'competition_id' => $this->competition->id,
        ]);
    }

    public function test_finishing_returns_the_vacant_prize_to_the_organizer()
    {
        $this->addPlayers(6);
        [$host, $guest] = $this->players;
        $this->competition->matches()->create([
            'host_id' => $host[1]->id, 'guest_id' => $guest[1]->id, 'winner' => $host[1]->id,
            'step' => 1, 'is_final' => 1, 'start_at' => now()->subHour(), 'end_at' => now(),
        ]);

        $this->assertTrue($this->competition->endAction());

        $this->assertSame(100000, (int) $this->organizer->fresh()->wallet);
        $this->assertSame(2700000, $this->held());
        $this->assertSame(2700000, (int) collect($this->players)->sum(fn ($p) => $p[0]->fresh()->wallet));
        $this->assertSame(0, $this->competition->fresh()->returnUnawardedPrizes());
        $this->assertSame(100000, (int) $this->organizer->fresh()->wallet);
    }

    public function test_the_command_settles_old_competitions_once_and_only_with_apply()
    {
        $this->addPlayers(5, true);
        $this->competition->forceFill(['status' => CompetitionStatus::FINISHED, 'end_at' => now()])->saveQuietly();
        $id = $this->competition->id;

        $this->artisan('competitions:return-unawarded-prizes', ['competition' => $id])->assertExitCode(0);
        $this->assertSame(0, (int) $this->organizer->fresh()->wallet);

        $this->artisan('competitions:return-unawarded-prizes', ['competition' => $id, '--apply' => true])->assertExitCode(0);
        $this->artisan('competitions:return-unawarded-prizes', ['competition' => $id, '--apply' => true])->assertExitCode(0);

        $this->assertSame(300000, (int) $this->organizer->fresh()->wallet);
        $this->assertSame(2500000, $this->held());
        $this->assertSame(1, WalletTransaction::where('user_id', $this->organizer->id)->count());
    }

    public function test_nothing_moves_when_every_rank_has_a_participant_or_ranks_are_missing()
    {
        $this->addPlayers(7, true);
        $this->assertSame(0, $this->competition->returnUnawardedPrizes());

        $this->competition->participants()->latest('id')->first()->forceFill(['placement' => null])->saveQuietly();
        $this->assertSame(0, $this->competition->returnUnawardedPrizes());
        $this->assertSame(array_sum(self::PRIZES), $this->held());
    }

    private function held(): int
    {
        return (int) $this->organizer->frozenAssets()->where('competition_id', $this->competition->id)
            ->where('type', FrozenAssetTypes::AS_AWARD)->sum('amount');
    }

    private function addPlayers(int $count, bool $ranked = false): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $user = $this->makeUser();
            $this->players[] = [$user, $this->competition->participants()->create([
                'participant_type' => morphName(User::class), 'participant_id' => $user->id,
                'status' => 1, 'placement' => $ranked ? $i : null,
            ])];
        }
    }

    private function makeUser(): User
    {
        return User::forceCreate([
            'username' => 'prz' . Str::lower(Str::random(10)), 'displayName' => 'کاربر تست',
            'email' => Str::random(12) . '@example.test', 'password' => bcrypt(Str::random(16)),
            'socials' => '[]', 'code_melli' => '', 'cart_number' => '', 'inactive' => 0,
            'is_VIP' => 0, 'type' => 2,
        ])->fresh();
    }
}

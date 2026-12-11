<?php

namespace Tests\Characterization;

use App\Competition\Commands\DrawLeagueCompetitionCommand;
use App\Competition\Commands\MakeGroupsCompetitionCommand;
use App\Competition\Commands\ShuffleCompetitionCommand;
use App\Enums\CompetitionStatus;
use App\Jobs\UpdateCompetitionStatusJob;
use App\Models\Competition\Competition;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Elimination\MatchesDeadLine;
use App\Models\MatchResultProposal;
use App\Models\Participant;
use App\Services\Match\MatchResponseService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\Characterization\Concerns\MoneyFixtures;
use Tests\Support\Snapshot;
use Tests\TestCase;

/**
 * Draws are random (Collection::shuffle cannot be seeded), so they are checked by invariants.
 * Result flows, the status job and auto-confirm use fixed pairings and are snapshotted.
 */
#[Group('characterization')]
class TournamentEngineTest extends TestCase
{
    use DatabaseTransactions;
    use MoneyFixtures;
    use Snapshot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMoney();
    }

    public static function entrantCounts(): array
    {
        return ['2' => [2], '3' => [3], '5' => [5], '8' => [8], '9' => [9], '16' => [16]];
    }

    // ── draws ───────────────────────────────────────────────────

    #[Group('TRN-10')]
    #[DataProvider('entrantCounts')]
    public function test_elimination_draw_places_every_entrant_once(int $count)
    {
        [$competition, $entrants] = $this->competitionWithEntrants($count, ['type' => 1]);

        app(ShuffleCompetitionCommand::class)->invokeShuffleAction($competition);

        $first = $competition->matches()->where('step', 1)->get();
        $placed = $first->pluck('host_id')->merge($first->pluck('guest_id'))->filter()->values()->all();
        $slots = 2 ** (int) ceil(log($count, 2));

        $this->assertEqualsCanonicalizing($entrants, $placed, 'every entrant is in round one exactly once');
        $this->assertCount(intdiv($slots, 2), $first, 'matches in round one');
        $byes = $first->filter(fn ($m) => is_null($m->host_id) xor is_null($m->guest_id));
        $this->assertCount($slots - $count, $byes, 'byes');
        $this->assertCount(0, $first->filter(fn ($m) => is_null($m->host_id) && is_null($m->guest_id)), 'empty matches');
        foreach ($byes as $bye) {
            $this->assertSame($bye->host_id ?: $bye->guest_id, $bye->winner, 'a bye advances its only player');
        }
    }

    #[Group('TRN-10')]
    #[DataProvider('entrantCounts')]
    public function test_league_draw_is_a_complete_double_round_robin(int $count)
    {
        [$competition, $entrants] = $this->competitionWithEntrants($count, ['type' => 2]);

        if ($count % 2 !== 0) {
            $this->expectExceptionMessage('زوج');
        }
        app(DrawLeagueCompetitionCommand::class)->invokeDrawing($competition);

        $matches = $competition->CompetitionLeagueMatches()->get();
        $pairs = $matches->map(fn ($m) => "{$m->host_id}>{$m->guest_id}");

        $this->assertCount($count * ($count - 1), $matches);
        $this->assertCount($count * ($count - 1), $pairs->unique(), 'each ordered pair plays exactly once');
        $this->assertCount(0, $matches->filter(fn ($m) => $m->host_id === $m->guest_id));
        $this->assertSame(2 * ($count - 1), $competition->LeagueWeeks()->count());
        foreach ($matches->groupBy('league_weeks_id') as $week) {
            $this->assertEqualsCanonicalizing(
                $entrants, $week->pluck('host_id')->merge($week->pluck('guest_id'))->all(), 'everyone plays once a week'
            );
        }
    }

    #[Group('TRN-10')]
    #[DataProvider('entrantCounts')]
    public function test_group_draw_puts_every_entrant_in_one_group(int $count)
    {
        $groups = max(1, intdiv($count, 4));
        $size = intdiv($count, $groups);
        [$competition, $entrants] = $this->competitionWithEntrants($count, ['type' => 3]);
        $competition->meta()->create(['key' => 'groupCompetitionData', 'value' => json_encode([
            'count_of_group' => $groups, 'count_of_each_group_members' => $size, 'count_of_each_group_goNext' => 1,
        ])]);

        app(MakeGroupsCompetitionCommand::class)->invokeGrouping($competition);

        $made = $competition->CompetitionGroups()->get();
        $members = $made->mapWithKeys(fn ($g) => [$g->id => DB::table('participant_group')->where('group_id', $g->id)->pluck('participant_id')]);

        $this->assertCount($groups, $made);
        $this->assertEqualsCanonicalizing($entrants, $members->flatten()->all());
        foreach ($members as $groupId => $ids) {
            $matches = DB::table('group_matches')->where('group_competition_id', $groupId)->get();
            $this->assertCount(intdiv(count($ids) * (count($ids) - 1), 2), $matches);
            $this->assertCount(count($matches), $matches->map(function ($m) {
                $pair = [$m->host_id, $m->guest_id];
                sort($pair);

                return implode('-', $pair);
            })->unique(), 'no pair twice');
        }
    }

    // ── results, advancement, ranks ─────────────────────────────

    #[Group('MAT-03')]
    #[Group('P0')]
    public function test_propose_confirm_reject_and_organizer_override()
    {
        $organizer = $this->user('organizer');
        $competition = $this->competition('cup', $organizer, [
            'is_online' => 1, 'status' => CompetitionStatus::IN_PROGRESS, 'start_at' => now()->subDay(), 'entry_price' => 0,
        ]);
        $players = [];
        $participants = [];
        foreach (['a', 'b', 'c', 'd'] as $i => $label) {
            $players[$label] = $this->user($label, 0, ['rank' => 1000 + $i * 100]);
            $participants[$label] = $competition->participants()->create(['participant_type' => 'User', 'participant_id' => $players[$label]->id]);
        }
        $semi1 = Matches::forceCreate(['competition_id' => $competition->id, 'step' => 1, 'host_id' => $participants['a']->id, 'guest_id' => $participants['b']->id, 'created_at' => now()]);
        $semi2 = Matches::forceCreate(['competition_id' => $competition->id, 'step' => 1, 'host_id' => $participants['c']->id, 'guest_id' => $participants['d']->id, 'created_at' => now()->addSecond()]);
        $service = app(MatchResponseService::class);
        $stages = [];

        // player proposes, opponent accepts
        $this->actingAs($players['a']);
        $this->propose($semi1, $players['a'], 2, 1, 'host');
        $this->actingAs($players['b']);
        $service->acceptResult($players['b'], $semi1->fresh());
        $stages['1 semi-final 1 accepted'] = $this->bracket($competition, $participants, $players);

        // player proposes, opponent rejects: nothing changes
        $this->actingAs($players['c']);
        $this->propose($semi2, $players['c'], 3, 0, 'host');
        $this->actingAs($players['d']);
        $service->rejectResult($players['d'], $semi2->fresh());
        $this->assertNull($semi2->fresh()->end_at);
        $stages['2 semi-final 2 rejected'] = $this->bracket($competition, $participants, $players);

        // organizer decides the disputed match the other way round
        $this->actingAs($organizer);
        app(\App\Competition\Commands\SetResultCompetitionCommand::class)
            ->invokeSetResult($competition->fresh(), $semi2->fresh(), true, 'guest', 1, 2);
        $stages['3 organizer sets semi-final 2'] = $this->bracket($competition, $participants, $players);

        $this->assertNotNull($semi2->fresh()->end_at);

        // organizer closes the round: the two winners meet in the final
        app(\App\Competition\Commands\NewStepCompetitionCommand::class)->execute($competition->fresh());
        $stages['4 next round'] = $this->bracket($competition, $participants, $players);

        $final = $competition->matches()->where('step', 2)->sole();
        $this->assertEqualsCanonicalizing([$participants['a']->id, $participants['d']->id], [$final->host_id, $final->guest_id]);
        $this->assertMatchesSnapshot('engine/result-flow', $stages, ['MAT-03', 'TRN-10']);
    }

    // ── status job ──────────────────────────────────────────────

    #[Group('JOB-01')]
    #[Group('TRN-11')]
    public function test_status_job_over_a_grid_of_states()
    {
        $organizer = $this->user('organizer');
        $starts = ['no start' => null, 'tomorrow' => now()->addDay(), 'in 30 seconds' => now()->addSeconds(30), 'now' => now(), 'yesterday' => now()->subDay()];
        $statuses = ['signing up' => 1, 'break' => 2, 'in progress' => 3, 'finished' => 4, 'canceled' => 5, 'draft' => 6];
        $cases = [];
        foreach ($statuses as $statusName => $status) {
            foreach ($starts as $startName => $start) {
                foreach (['open' => null, 'ended' => now()->subHour()] as $endName => $end) {
                    $key = "{$statusName} / start {$startName} / {$endName}";
                    $cases[$key] = $this->competition('grid' . count($cases), $organizer, [
                        'status' => $status, 'start_at' => $start, 'end_at' => $end,
                    ]);
                }
            }
        }

        (new UpdateCompetitionStatusJob())->handle();

        // KB-13: current behavior is wrong: drafts leave the draft state, and a missing start time means finished
        $this->assertMatchesSnapshot('engine/status-job', array_map(
            fn (Competition $c) => \App\Enums\CompetitionStatus::getStatusName((int) $c->fresh()->status),
            $cases
        ), ['JOB-01']);
    }

    // ── auto-confirm ────────────────────────────────────────────

    #[Group('MAT-05')]
    #[Group('JOB-02')]
    public function test_auto_confirm_command_with_and_without_dry_run()
    {
        $organizer = $this->user('organizer');
        $competition = $this->competition('cup', $organizer, [
            'is_online' => 1, 'status' => CompetitionStatus::IN_PROGRESS, 'start_at' => now()->subDay(), 'entry_price' => 0,
        ]);
        $host = $this->user('host', 0, ['rank' => 1000]);
        $guest = $this->user('guest', 0, ['rank' => 1000]);
        $match = Matches::forceCreate([
            'competition_id' => $competition->id, 'step' => 1,
            'host_id'  => $competition->participants()->create(['participant_type' => 'User', 'participant_id' => $host->id])->id,
            'guest_id' => $competition->participants()->create(['participant_type' => 'User', 'participant_id' => $guest->id])->id,
        ]);
        $deadline = now()->addDay();
        MatchesDeadLine::query()->create(['competition_id' => $competition->id, 'step' => 1, 'end_at' => $deadline]);
        $this->propose($match, $host, 2, 0, 'host');

        $states = [];
        $record = function (string $name) use (&$states, $match, $host, $guest) {
            $fresh = $match->fresh();
            $states[$name] = [
                'ended'      => !is_null($fresh->end_at),
                'winner'     => $fresh->winner === $fresh->host_id ? 'host' : $fresh->winner,
                'proposal'   => (int) MatchResultProposal::query()->where('user_id', $host->id)->value('status'),
                'host_rank'  => $host->fresh()->rank,
                'guest_rank' => $guest->fresh()->rank,
            ];
        };

        Carbon::setTestNow($deadline->copy()->subMinute());
        $this->artisan('matches:auto-confirm')->assertExitCode(0);
        $record('1 one minute before the deadline');

        Carbon::setTestNow($deadline->copy()->addMinute());
        $this->artisan('matches:auto-confirm', ['--dry-run' => true])->assertExitCode(0);
        $record('2 after the deadline, dry run');

        $this->artisan('matches:auto-confirm')->assertExitCode(0);
        $record('3 after the deadline');

        $this->artisan('matches:auto-confirm')->assertExitCode(0);
        $record('4 run again');

        $this->assertSame($states['3 after the deadline'], $states['4 run again']);
        $this->assertMatchesSnapshot('engine/auto-confirm', $states, ['MAT-05', 'JOB-02']);
    }

    // ── helpers ─────────────────────────────────────────────────

    /** @return array{Competition,string[]} the competition and its participant ids */
    private function competitionWithEntrants(int $count, array $attributes): array
    {
        $organizer = $this->user('organizer');
        $competition = $this->competition('cup', $organizer, $attributes + ['capacity' => $count, 'entry_price' => 0]);
        $ids = [];
        for ($i = 1; $i <= $count; $i++) {
            $ids[] = $competition->participants()->create([
                'participant_type' => 'User', 'participant_id' => $this->user("p{$i}")->id,
            ])->id;
        }
        $this->actingAs($organizer);

        return [$competition->fresh(), $ids];
    }

    private function propose(Matches $match, $user, int $hostScore, int $guestScore, string $winner): void
    {
        $match->resultProposals()->save(new MatchResultProposal([
            'competition_id' => $match->competition_id, 'user_id' => $user->id,
            'host_score' => $hostScore, 'guest_score' => $guestScore, 'winner' => $winner,
            'status' => MatchResultProposal::PENDING,
        ]));
    }

    private function bracket(Competition $competition, array $participants, array $players): array
    {
        $names = [];
        foreach ($participants as $label => $participant) {
            $names[(string) $participant->id] = $label;
        }
        $name = fn ($id) => is_null($id) ? null : ($names[(string) $id] ?? $id);

        return [
            'matches' => $competition->matches()->orderBy('step')->orderBy('created_at')->get()->map(fn ($m) => [
                'step'  => (int) $m->step,
                'host'  => $name($m->host_id),
                'guest' => $name($m->guest_id),
                'score' => "{$m->host_score}-{$m->guest_score}",
                'winner' => $name($m->winner),
                'ended' => !is_null($m->end_at),
                'final' => (bool) $m->is_final,
            ])->all(),
            'ranks' => array_map(fn ($player) => $player->fresh()->rank, $players),
        ];
    }
}

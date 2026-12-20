<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamMembershipService;
use App\Services\Team\TeamSettings;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamMembershipConcurrencyTest extends TestCase
{
    // No DatabaseTransactions: worker connections must see committed fixtures.
    private ?Game $game = null;

    private bool $removeDefaults = false;

    private function fixture(): array
    {
        $this->assertSame('atorit_test', config('database.connections.mysql.database'));
        // The service lazily inserts this global lock row. Unlike transactional
        // tests, committed worker fixtures must clean up any row they introduce.
        $this->removeDefaults = !DB::table('options')->where('key', 'teams.settings.defaults')->exists();
        $this->game = Game::factory()->teamsEnabled()->create();
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $team = Team::factory()->for($this->game)->for($owner, 'owner')->create();

        return [$owner, $team];
    }

    protected function tearDown(): void
    {
        try {
            if ($this->game) {
                $ids = DB::table('teams')->where('game_id', $this->game->id)->pluck('id');
                foreach (['team_membership_events', 'team_membership_requests', 'team_captain_revisions', 'team_memberships'] as $table) {
                    DB::table($table)->whereIn('team_id', $ids)->delete();
                }
                DB::table('team_creation_offers')->where('game_id', $this->game->id)->delete();
                DB::table('teams')->whereIn('id', $ids)->delete();
                $scope = 'teams.settings.game.'.$this->game->id;
                DB::table('team_setting_revisions')->where('scope', $scope)->delete();
                DB::table('options')->where('key', $scope)->delete();
                $this->game->delete();
            }
        } finally {
            try {
                if ($this->removeDefaults) {
                    DB::table('options')->where('key', 'teams.settings.defaults')->delete();
                    $this->assertDatabaseMissing('options', ['key' => 'teams.settings.defaults']);
                }
            } finally {
                parent::tearDown();
            }
        }
    }

    private function race(array $operations): array
    {
        $workers = [];
        try {
            foreach ($operations as $operation) {
                $input = new InputStream();
                $process = new Process([PHP_BINARY, base_path('tests/Support/team-membership-worker.php'), ...array_map('strval', $operation)], base_path());
                $process->setInput($input);
                $process->setTimeout(30);
                $workers[] = [$process, $input];
                $process->start();
            }
            foreach ($workers as [$process, $input]) {
                $this->assertTrue($process->waitUntil(fn ($type, $buffer) => str_contains($process->getOutput(), 'READY')), $process->getErrorOutput());
            }

            // Hold the common settings lock until both independent PHP workers
            // have been released. They then compete for the same transaction gate.
            DB::beginTransaction();
            try {
                DB::table('options')->where('key', 'teams.settings.defaults')->lockForUpdate()->first();
                foreach ($workers as [$process, $input]) {
                    $input->write("GO\n");
                    $input->close();
                }
                usleep(250000);
            } finally {
                DB::rollBack();
            }

            $results = [];
            foreach ($workers as [$process, $input]) {
                $process->wait();
                $this->assertTrue($process->isSuccessful(), $process->getErrorOutput().$process->getOutput());
                $this->assertSame(1, preg_match('/RESULT:(success|rejected)/', $process->getOutput(), $match));
                $results[] = $match[1];
            }
            sort($results);

            return $results;
        } finally {
            foreach ($workers as [$process, $input]) {
                $input->close();
                if ($process->isRunning()) {
                    $process->stop(1);
                }
            }
        }
    }

    public function test_two_members_competing_for_last_slot(): void
    {
        [$owner, $team] = $this->fixture();
        app(TeamSettings::class)->setGameOverrides(User::findOrFail(Seeded::GOD_ID), $this->game, ['max_members' => 1]);
        $service = app(TeamMembershipService::class);
        $a = $service->invite($owner, User::findOrFail(Seeded::MEMBER_ID), $team);
        $b = $service->invite($owner, User::findOrFail(Seeded::VERIFIED_ID), $team);
        $this->assertSame(['rejected', 'success'], $this->race([
            ['accept', Seeded::MEMBER_ID, $a], ['accept', Seeded::VERIFIED_ID, $b],
        ]));
        $this->assertSame(1, DB::table('team_memberships')->where('team_id', $team->id)->count());
        $this->assertSame(1, DB::table('team_membership_requests')->whereIn('id', [$a, $b])->where('status', 'accepted')->count());
    }

    public function test_same_member_competing_between_two_teams(): void
    {
        [$owner, $team] = $this->fixture();
        $other = Team::factory()->for($this->game)->for($owner, 'owner')->create();
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $service = app(TeamMembershipService::class);
        $a = $service->invite($owner, $member, $team);
        $b = $service->invite($owner, $member, $other);
        $this->assertSame(['success', 'success'], $this->race([
            ['accept', $member->id, $a], ['accept', $member->id, $b],
        ]));
        $this->assertSame(1, DB::table('team_memberships')->where('game_id', $this->game->id)->where('user_id', $member->id)->count());
        $this->assertSame(1, DB::table('team_membership_requests')->whereIn('id', [$a, $b])->where('status', 'accepted')->count());
        $this->assertSame(1, DB::table('team_membership_requests')->whereIn('id', [$a, $b])->where('status', 'transfer_ready')->count());
        $this->assertSame(1, DB::table('team_membership_events')->whereIn('request_id', [$a, $b])->where('event', 'joined')->count());
    }

    public function test_expiry_and_acceptance_cannot_both_win(): void
    {
        [$owner, $team] = $this->fixture();
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $id = app(TeamMembershipService::class)->invite($owner, $member, $team);
        DB::table('team_membership_requests')->where('id', $id)->update(['expires_at' => now()->subSecond()]);
        $this->assertSame(['rejected', 'success'], $this->race([
            ['accept', $member->id, $id], ['expiry'],
        ]));
        $this->assertDatabaseHas('team_membership_requests', ['id' => $id, 'status' => 'expired']);
        $this->assertDatabaseMissing('team_memberships', ['team_id' => $team->id]);
        $this->assertSame(1, DB::table('team_membership_events')->where('request_id', $id)->where('event', 'expired')->count());
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class GiftWalletConcurrencyTest extends TestCase
{
    // Committed fixtures are required for independent worker connections.
    private ?User $user = null;

    private function fixture(): User
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('mysql', config('database.default'));
        $this->assertSame('mysql-test', config('database.connections.mysql.host'));
        $this->assertSame('atorit_test', DB::connection()->getDatabaseName());
        $this->assertSame(0, DB::transactionLevel());
        $token = Str::lower(Str::random(12));
        $this->user = User::forceCreate([
            'username' => 'gift_'.$token,
            'displayName' => 'Gift race fixture',
            'email' => $token.'@example.test',
            'phone' => '090'.random_int(10000000, 99999999),
            'phone_verified_at' => now(),
            'password' => 'unused',
            'socials' => '[]',
            'code_melli' => '',
            'cart_number' => '',
            'inactive' => 0,
            'is_VIP' => 0,
            'type' => 2,
            'wallet' => 7000,
            'birthday' => '1995-03-21',
        ]);
        $this->user->updateGiftWallet(1000.25);

        return $this->user;
    }

    protected function tearDown(): void
    {
        try {
            if ($this->user) {
                DB::table('gift_wallet_transactions')->where('user_id', $this->user->id)->delete();
                $this->user->meta()->delete();
                $this->user->forceDelete();
            }
        } finally {
            parent::tearDown();
        }
    }

    private function race(User $user, array $operations): array
    {
        $workers = [];
        try {
            foreach ($operations as $operation) {
                $input = new InputStream();
                $process = new Process([PHP_BINARY, base_path('tests/Support/gift-wallet-worker.php'), (string) $user->id, ...array_map('strval', $operation)], base_path());
                $process->setInput($input);
                $process->setTimeout(30);
                $workers[] = [$process, $input];
                $process->start();
            }
            foreach ($workers as [$process, $input]) {
                $this->assertTrue($process->waitUntil(fn ($type, $buffer) => str_contains($process->getOutput(), 'READY')), $process->getErrorOutput());
            }
            DB::beginTransaction();
            try {
                User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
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
                $this->assertSame(1, preg_match('/^RESULT:(success|rejected):(.+)$/m', $process->getOutput(), $match));
                $results[] = [$match[1], $match[2]];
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

    private function assertBalances(User $user, float $expected, int $count): void
    {
        $this->assertSame($expected, $user->fresh()->getGiftWallet());
        $this->assertSame(7000, (int) $user->fresh()->wallet);
        $this->assertSame(0, $user->wallTransactions()->count());
        $rows = DB::table('gift_wallet_transactions')->where('user_id', $user->id)->orderBy('id')->get();
        $this->assertCount($count, $rows);
        $before = 1000.25;
        foreach ($rows as $row) {
            $this->assertSame($before, (float) $row->balance_before);
            $before += (int) $row->delta;
            $this->assertSame($before, (float) $row->balance_after);
        }
        $this->assertSame($expected, $before);
    }

    public function test_concurrent_distinct_credits_do_not_lose_balance(): void
    {
        $user = $this->fixture();
        $results = $this->race($user, [
            [200, 'transfer_received', 'transfer:1', 'transfer:1:credit'],
            [300, 'transfer_received', 'transfer:2', 'transfer:2:credit'],
        ]);
        $this->assertSame(['success', 'success'], array_column($results, 0));
        $this->assertBalances($user, 1500.25, 2);
    }

    public function test_concurrent_replay_posts_exactly_once(): void
    {
        $user = $this->fixture();
        $operation = [300, 'transfer_received', 'transfer:1', 'transfer:1:credit'];
        $results = $this->race($user, [$operation, $operation]);
        $this->assertSame(['success', 'success'], array_column($results, 0));
        $this->assertSame($results[0][1], $results[1][1]);
        $this->assertBalances($user, 1300.25, 1);
    }

    public function test_competing_debits_cannot_overdraw(): void
    {
        $user = $this->fixture();
        $results = $this->race($user, [
            [-800, 'ticket_spend', 'order:1', 'order:1:spend'],
            [-800, 'ticket_spend', 'order:2', 'order:2:spend'],
        ]);
        $this->assertSame(['rejected', 'success'], array_column($results, 0));
        $this->assertSame('Gift wallet balance outside supported range.', $results[0][1]);
        $this->assertBalances($user, 200.25, 1);
    }

    public function test_conflicting_replay_cannot_change_original_payload(): void
    {
        $user = $this->fixture();
        $results = $this->race($user, [
            [200, 'transfer_received', 'transfer:1', 'transfer:1:credit'],
            [300, 'transfer_received', 'transfer:1', 'transfer:1:credit'],
        ]);
        $this->assertSame(['rejected', 'success'], array_column($results, 0));
        $this->assertSame('Conflicting gift wallet operation.', $results[0][1]);
        $entry = DB::table('gift_wallet_transactions')->where('user_id', $user->id)->first();
        $this->assertContains((int) $entry->delta, [200, 300]);
        $this->assertBalances($user, 1000.25 + (int) $entry->delta, 1);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Competition\Leauge\LeagueMatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\Support\Seeded;
use Tests\TestCase;

/**
 * DDL commits implicitly on MySQL: run on the isolated seeded test database
 * without DatabaseTransactions and restore the widened schema in finally.
 */
class MatchTimeIdentifierMigrationTest extends TestCase
{
    private function migration()
    {
        return require database_path('migrations/2026_12_15_235900_widen_match_time_conversation_matchable_id.php');
    }

    private function insertIdentifier(string $value): int
    {
        $participant = DB::table('participants')
            ->where('competition_id', Seeded::COMPETITION_LEAGUE)
            ->where('participant_type', 'User')
            ->first();

        $this->assertNotNull($participant);

        return DB::table('match_time_conversations')->insertGetId([
            'matchable_type' => (new LeagueMatch())->getMorphClass(),
            'matchable_id' => $value,
            'participant_id' => $participant->id,
            'user_id' => $participant->participant_id,
            'status' => 0,
        ]);
    }

    private function identifiers(array $ids): array
    {
        return DB::table('match_time_conversations')->whereIn('id', $ids)
            ->orderBy('id')->pluck('matchable_id')->map(fn ($value) => (string) $value)->all();
    }

    public function test_upgrade_preserves_existing_numeric_rows_and_index(): void
    {
        $migration = $this->migration();
        $ids = [];
        $expected = ['0', '1', '18446744073709551615'];

        try {
            $migration->down();
            foreach ($expected as $value) {
                $ids[] = $this->insertIdentifier($value);
            }
            $this->assertSame($expected, $this->identifiers($ids));

            $migration->up();
            $this->assertSame('varchar', Schema::getColumnType('match_time_conversations', 'matchable_id'));
            $this->assertSame($expected, $this->identifiers($ids));

            $indexes = Schema::getIndexes('match_time_conversations');
            $this->assertTrue(collect($indexes)->contains(
                fn (array $index) => $index['columns'] === ['matchable_type', 'matchable_id']
                    && !$index['unique']
            ));

            $migration->down();
            $this->assertSame($expected, $this->identifiers($ids));
        } finally {
            DB::table('match_time_conversations')->whereIn('id', $ids)->delete();
            if (Schema::getColumnType('match_time_conversations', 'matchable_id') !== 'varchar') {
                $migration->up();
            }
        }
    }

    public function test_rollback_refuses_values_that_would_lose_information(): void
    {
        $migration = $this->migration();
        foreach (['a1234567-89ab-4cde-8f01-23456789abcd', '001', '18446744073709551616', '-1', '', "12\n"] as $value) {
            $id = $this->insertIdentifier($value);
            try {
                try {
                    $migration->down();
                    $this->fail('Unsafe rollback was not rejected.');
                } catch (RuntimeException $exception) {
                    $this->assertStringContainsString('Cannot roll back matchable_id', $exception->getMessage());
                }
                $this->assertSame('varchar', Schema::getColumnType('match_time_conversations', 'matchable_id'));
                $this->assertSame([$value], $this->identifiers([$id]));
            } finally {
                DB::table('match_time_conversations')->where('id', $id)->delete();
                if (Schema::getColumnType('match_time_conversations', 'matchable_id') !== 'varchar') {
                    $migration->up();
                }
            }
        }
    }
}

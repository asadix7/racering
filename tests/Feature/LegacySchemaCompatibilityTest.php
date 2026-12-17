<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LegacySchemaCompatibilityTest extends TestCase
{
    public function test_fresh_schema_preserves_legacy_fields_and_capacity(): void
    {
        $this->assertTrue(Schema::hasColumns('discount', ['active', 'quantity_per_user', 'user_id']));
        $this->assertTrue(Schema::hasColumns('fake_matches', ['start_at', 'is_final']));
        $this->assertTrue(Schema::hasColumn('matches', 'start_at_update_count'));
        $this->assertTrue(collect(Schema::getIndexes('discount'))->contains(
            fn (array $index) => $index['columns'] === ['user_id'] && !$index['unique']
        ));

        $columns = collect(Schema::getColumns('fake_matches'))->keyBy('name');
        foreach (['host_name', 'guest_name', 'step', 'start_at'] as $name) {
            $this->assertTrue($columns[$name]['nullable']);
        }

        $counter = collect(Schema::getColumns('competitions'))->keyBy('name')['start_at_update_count'];
        $this->assertSame('int unsigned', $counter['type']);

        $expected = [
            ['announcement', 'description', 'mediumtext'],
            ['blog_posts', 'user_tags', 'mediumtext'],
            ['chart_data', 'value', 'longtext'],
            ['clans', 'clanPicture', 'longtext'],
            ['events', 'eventPicture', 'longtext'],
            ['games', 'gamePictures', 'longtext'],
            ['games', 'rankingData', 'longtext'],
            ['messages', 'message', 'longtext'],
            ['ticket_messages', 'content', 'longtext'],
            ['users', 'joined_teams', 'longtext'],
            ['visits', 'list', 'longtext'],
        ];
        foreach ($expected as [$table, $column, $type]) {
            $this->assertSame($type, Schema::getColumnType($table, $column), "$table.$column");
        }
    }

    public function test_existing_discount_values_survive_repeated_compatibility_migrations(): void
    {
        $id = DB::table('discount')->insertGetId([
            'name' => 'legacy-schema-' . bin2hex(random_bytes(6)),
            'value' => 100,
            'active' => 0,
            'quantity_per_user' => 2,
            'user_id' => 4294967296,
        ]);
        try {
            foreach ([
                '2026_12_17_000001_preserve_legacy_discount_columns.php',
                '2026_12_17_000002_preserve_legacy_match_columns.php',
                '2026_12_17_000003_preserve_legacy_text_capacity.php',
            ] as $file) {
                $migration = require database_path('migrations/' . $file);
                $migration->up();
                $migration->up();
            }

            $row = DB::table('discount')->find($id);
            $this->assertSame(0, (int) $row->active);
            $this->assertSame(2, (int) $row->quantity_per_user);
            $this->assertSame('4294967296', (string) $row->user_id);
        } finally {
            DB::table('discount')->where('id', $id)->delete();
        }
    }
}

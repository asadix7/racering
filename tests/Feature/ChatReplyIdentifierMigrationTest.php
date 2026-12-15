<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\Support\Seeded;
use Tests\TestCase;

// DDL is not transactional on MySQL; restore the widened schema in finally.
class ChatReplyIdentifierMigrationTest extends TestCase
{
    public function test_migration_preserves_legacy_replies_and_guards_rollback(): void
    {
        $migration = require database_path('migrations/2026_12_16_000001_widen_message_reply_identifier.php');
        $ids = [
            'b1234567-89ab-4cde-8f01-23456789abcd',
            'c1234567-89ab-4cde-8f01-23456789abcd',
            'd1234567-89ab-4cde-8f01-23456789abcd',
        ];
        $values = [null, '0', '18446744073709551615'];

        try {
            $migration->down();
            foreach ($ids as $i => $id) {
                DB::table('messages')->insert([
                    'id' => $id,
                    'chat_id' => Seeded::CHAT_UUID,
                    'from_id' => Seeded::MEMBER_ID,
                    'from_type' => 'User',
                    'contentType' => 'text',
                    'message' => json_encode(['text' => 'Migration fixture']),
                    'reply_id' => $values[$i],
                ]);
            }
            $migration->up();
            $this->assertSame('varchar', Schema::getColumnType('messages', 'reply_id'));
            foreach ($ids as $i => $id) {
                $this->assertSame($values[$i], DB::table('messages')->where('id', $id)->value('reply_id'));
            }

            $uuid = 'a1234567-89ab-4cde-8f01-23456789abcd';
            DB::table('messages')->where('id', $ids[1])->update(['reply_id' => $uuid]);
            try {
                $migration->down();
                $this->fail('Unsafe rollback was not rejected.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('Cannot roll back reply_id', $exception->getMessage());
            }
            $this->assertSame('varchar', Schema::getColumnType('messages', 'reply_id'));
            $this->assertSame($uuid, DB::table('messages')->where('id', $ids[1])->value('reply_id'));
        } finally {
            DB::table('messages')->whereIn('id', $ids)->delete();
            if (Schema::getColumnType('messages', 'reply_id') !== 'varchar') {
                $migration->up();
            }
        }
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Match uses UUIDs; league/group matches use numeric IDs.
    // Keep the existing morph type, composite index and all stored values.
    public function up(): void
    {
        Schema::table('match_time_conversations', function (Blueprint $table) {
            $table->string('matchable_id', 255)->collation('utf8mb4_unicode_ci')->change();
        });
    }

    public function down(): void
    {
        // MySQL DDL is not transactional. Quiesce writes before migrating/rolling back.
        // Refuse to narrow if any value cannot round-trip to an unsigned BIGINT.
        $unsafe = DB::table('match_time_conversations')
            ->whereRaw(
                "(CHAR_LENGTH(matchable_id) = 0
                    OR REGEXP_LIKE(matchable_id, '[^0-9]', 'c')
                    OR (CHAR_LENGTH(matchable_id) > 1 AND LEFT(matchable_id, 1) = '0')
                    OR CHAR_LENGTH(matchable_id) > 20
                    OR (CHAR_LENGTH(matchable_id) = 20
                        AND CAST(matchable_id AS BINARY) > CAST(? AS BINARY)))",
                ['18446744073709551615']
            )->exists();

        if ($unsafe) {
            throw new \RuntimeException(
                'Cannot roll back matchable_id: non-canonical or non-numeric identifiers would lose data.'
            );
        }

        Schema::table('match_time_conversations', function (Blueprint $table) {
            $table->unsignedBigInteger('matchable_id')->change();
        });
    }
};

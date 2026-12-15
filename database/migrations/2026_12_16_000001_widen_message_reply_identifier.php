<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Messages use UUIDs. Preserve existing numeric values and NULLs.
        Schema::table('messages', function (Blueprint $table) {
            $table->string('reply_id', 36)->nullable()->collation('utf8mb4_unicode_ci')->change();
        });
    }

    public function down(): void
    {
        // Stop writers before DDL. Never silently narrow stored UUIDs.
        $unsafe = DB::table('messages')->whereNotNull('reply_id')->whereRaw(
            "(CHAR_LENGTH(reply_id) = 0
                OR REGEXP_LIKE(reply_id, '[^0-9]', 'c')
                OR (CHAR_LENGTH(reply_id) > 1 AND LEFT(reply_id, 1) = '0')
                OR CHAR_LENGTH(reply_id) > 20
                OR (CHAR_LENGTH(reply_id) = 20
                    AND CAST(reply_id AS BINARY) > CAST(? AS BINARY)))",
            ['18446744073709551615']
        )->exists();

        if ($unsafe) {
            throw new \RuntimeException('Cannot roll back reply_id: identifiers would lose data.');
        }

        Schema::table('messages', function (Blueprint $table) {
            $table->unsignedBigInteger('reply_id')->nullable()->change();
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Unofficial competitions create the match first and enter the result later,
     * so scores / winner / end time must be allowed to be empty.
     */
    public function up(): void
    {
        if (!Schema::hasTable('fake_matches')) {
            return;
        }

        foreach (['host_score', 'guest_score'] as $col) {
            if (Schema::hasColumn('fake_matches', $col)) {
                DB::statement("ALTER TABLE `fake_matches` MODIFY `{$col}` INT NULL DEFAULT NULL");
            }
        }
        if (Schema::hasColumn('fake_matches', 'winner')) {
            DB::statement("ALTER TABLE `fake_matches` MODIFY `winner` VARCHAR(255) NULL DEFAULT NULL");
        }
        if (Schema::hasColumn('fake_matches', 'end_at')) {
            DB::statement("ALTER TABLE `fake_matches` MODIFY `end_at` TIMESTAMP NULL DEFAULT NULL");
        }
    }

    public function down(): void
    {
        // intentionally empty: making the columns NOT NULL again could fail on existing rows
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('team_competition_roster_revisions', function (Blueprint $table) {
            $table->text('exception_reason')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('team_competition_roster_revisions')->whereNotNull('exception_reason')->exists()) {
            throw new \RuntimeException('Preserve exceptional roster audit history before rollback.');
        }
        Schema::table('team_competition_roster_revisions', function (Blueprint $table) {
            $table->dropColumn('exception_reason');
        });
    }
};

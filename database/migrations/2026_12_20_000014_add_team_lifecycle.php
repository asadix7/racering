<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->string('lifecycle_status', 16)->default('active');
            $table->index(['game_id', 'lifecycle_status'], 'teams_game_lifecycle_index');
        });
        if (Schema::hasIndex('teams', 'teams_game_id_foreign')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->dropIndex('teams_game_id_foreign');
            });
        }
        Schema::create('team_lifecycle_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('previous_status', 16);
            $table->string('new_status', 16);
            $table->text('reason');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('team_lifecycle_revisions')->exists() || DB::table('teams')->where('lifecycle_status', '!=', 'active')->exists()) {
            throw new RuntimeException('Cannot remove team lifecycle history.');
        }
        // InnoDB may remove its implicit game_id index when the composite
        // index is added. Restore a supporting index before dropping it.
        if (!Schema::hasIndex('teams', 'teams_game_id_foreign')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->index('game_id', 'teams_game_id_foreign');
            });
        }
        Schema::table('teams', function (Blueprint $table) {
            $table->dropIndex('teams_game_lifecycle_index');
            $table->dropColumn('lifecycle_status');
        });
        Schema::drop('team_lifecycle_revisions');
    }
};

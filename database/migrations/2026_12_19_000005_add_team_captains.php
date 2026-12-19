<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_memberships', function (Blueprint $table) {
            $table->unsignedTinyInteger('captain_priority')->nullable();
            $table->json('captain_permissions')->nullable();
            $table->unique(['team_id', 'captain_priority'], 'team_memberships_captain_priority_unique');
        });

        Schema::create('team_captain_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->json('old_values');
            $table->json('new_values');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('team_captain_revisions')->exists()
            || DB::table('team_memberships')->whereNotNull('captain_priority')->exists()
            || DB::table('team_memberships')->whereNotNull('captain_permissions')->exists()) {
            throw new RuntimeException('Cannot roll back captain assignments or history.');
        }

        Schema::drop('team_captain_revisions');
        Schema::table('team_memberships', function (Blueprint $table) {
            $table->dropUnique('team_memberships_captain_priority_unique');
            $table->dropColumn(['captain_priority', 'captain_permissions']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Phase 01 has no ownership transfers. Existing foundation rows, if any,
        // have their original owner as creator. Do not infer legacy memberships.
        Schema::table('teams', function (Blueprint $table) {
            $table->unsignedBigInteger('creator_id')->nullable();
        });
        DB::table('teams')->whereNull('creator_id')->update(['creator_id' => DB::raw('owner_id')]);
        Schema::table('teams', function (Blueprint $table) {
            $table->unsignedBigInteger('creator_id')->nullable(false)->change();
        });
        Schema::table('teams', function (Blueprint $table) {
            $table->index(['creator_id', 'game_id'], 'teams_creator_game_index');
            $table->unique(['id', 'game_id'], 'teams_id_game_unique');
            $table->foreign('creator_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::create('team_memberships', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('team_id');
            $table->unsignedBigInteger('game_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();

            $table->unique(['user_id', 'game_id'], 'team_memberships_user_game_unique');
            $table->index(['team_id', 'game_id'], 'team_memberships_team_game_index');
            $table->foreign(['team_id', 'game_id'], 'team_memberships_team_game_foreign')
                ->references(['id', 'game_id'])->on('teams')->restrictOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('teams')->exists() || DB::table('team_memberships')->exists()) {
            throw new RuntimeException('Cannot roll back team creation while team or membership records exist.');
        }

        Schema::drop('team_memberships');
        Schema::table('teams', function (Blueprint $table) {
            $table->dropForeign(['creator_id']);
            $table->dropUnique('teams_id_game_unique');
            $table->dropIndex('teams_creator_game_index');
            $table->dropColumn('creator_id');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_roster_locks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('team_id');
            $table->unsignedBigInteger('game_id');
            $table->string('roster_reference', 100);
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
            $table->foreign(['team_id', 'game_id'], 'team_roster_locks_team_game_foreign')
                ->references(['id', 'game_id'])->on('teams')->restrictOnDelete();
            $table->unique(['user_id', 'roster_reference'], 'team_roster_locks_reference_unique');
            $table->index(['user_id', 'game_id', 'released_at'], 'team_roster_locks_active_index');
            $table->index(['team_id', 'game_id'], 'team_roster_locks_team_game_index');
        });
    }

    public function down(): void
    {
        if (DB::table('team_roster_locks')->exists()) {
            throw new RuntimeException('Cannot roll back roster lock history.');
        }
        Schema::drop('team_roster_locks');
    }
};

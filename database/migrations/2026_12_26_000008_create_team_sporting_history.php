<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('team_sporting_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained('competitions')->restrictOnDelete();
            $table->foreignId('game_id')->constrained('games')->restrictOnDelete();
            $table->string('match_kind', 16);
            $table->string('match_id', 36);
            $table->foreignId('host_team_id')->constrained('teams')->restrictOnDelete();
            $table->foreignId('guest_team_id')->constrained('teams')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('host_score');
            $table->unsignedSmallInteger('guest_score');
            $table->json('host_players');
            $table->json('guest_players');
            $table->timestamp('created_at')->nullable();
            $table->unique(['match_kind', 'match_id'], 'tsr_match_unique');
        });
        Schema::create('team_sporting_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained('games')->restrictOnDelete();
            $table->string('subject_kind', 8);
            $table->unsignedBigInteger('subject_id');
            $table->decimal('rating', 14, 4);
            $table->unsignedInteger('played')->default(0);
            $table->unsignedInteger('wins')->default(0);
            $table->unsignedInteger('draws')->default(0);
            $table->unsignedInteger('losses')->default(0);
            $table->unique(['game_id', 'subject_kind', 'subject_id'], 'tsrating_subject_unique');
            $table->index(['game_id', 'subject_kind', 'rating'], 'tsrating_ladder_index');
        });
        Schema::create('team_sporting_rating_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('result_id')->constrained('team_sporting_results')->restrictOnDelete();
            $table->foreignId('rating_id')->constrained('team_sporting_ratings')->restrictOnDelete();
            $table->decimal('rating_before', 14, 4);
            $table->decimal('rating_after', 14, 4);
            $table->unsignedTinyInteger('points');
            $table->unique(['result_id', 'rating_id'], 'tsre_result_rating_unique');
        });
        Schema::create('team_sporting_honors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained('competitions')->restrictOnDelete();
            $table->foreignId('team_id')->constrained('teams')->restrictOnDelete();
            $table->string('subject_kind', 8);
            $table->unsignedBigInteger('subject_id');
            $table->unsignedInteger('placement');
            $table->string('medal', 8)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->unique(['competition_id', 'subject_kind', 'subject_id'], 'tsh_comp_subject_unique');
            $table->index(['subject_kind', 'subject_id'], 'tsh_subject_index');
        });
    }

    public function down(): void
    {
        foreach (['team_sporting_honors', 'team_sporting_rating_events', 'team_sporting_ratings', 'team_sporting_results'] as $table) {
            if (DB::table($table)->exists()) {
                throw new \RuntimeException('Preserve team sporting history.');
            }
        }
        foreach (['team_sporting_honors', 'team_sporting_rating_events', 'team_sporting_ratings', 'team_sporting_results'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

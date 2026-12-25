<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('team_match_appearances', function (Blueprint $table) {
            $table->id();
            $table->string('match_kind', 16);
            $table->string('match_id', 36);
            $table->foreignId('roster_revision_id')->constrained('team_competition_roster_revisions')->restrictOnDelete();
            $table->json('player_ids');
            $table->timestamp('created_at')->nullable();
            $table->unique(['match_kind', 'match_id', 'roster_revision_id'], 'tma_match_roster_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_match_appearances');
    }
};

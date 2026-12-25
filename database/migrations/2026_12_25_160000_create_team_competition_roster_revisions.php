<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('team_competition_roster_revisions', function (Blueprint $table) {
            $table->id();
            $table->uuid('participant_id');
            $table->foreign('participant_id', 'tcr_participant_fk')->references('id')->on('participants')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('revision');
            $table->json('starters');
            $table->json('reserves');
            $table->timestamp('created_at')->nullable();
            $table->unique(['participant_id', 'revision'], 'tcr_participant_revision_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_competition_roster_revisions');
    }
};

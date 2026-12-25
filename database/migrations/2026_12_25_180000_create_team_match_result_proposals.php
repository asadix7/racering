<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('team_match_result_proposals', function (Blueprint $table) {
            $table->id();
            $table->string('match_kind', 16);
            $table->string('match_id', 36);
            $table->uuid('proposer_participant_id');
            $table->foreign('proposer_participant_id', 'tmrp_proposer_fk')->references('id')->on('participants')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('responder_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->json('payload');
            $table->string('status', 16);
            $table->text('reason')->nullable();
            $table->timestamps();
            $table->unique(['match_kind', 'match_id'], 'tmrp_match_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_match_result_proposals');
    }
};

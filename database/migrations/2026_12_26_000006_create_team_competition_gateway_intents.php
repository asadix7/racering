<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('team_competition_gateway_intents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('team_id')->constrained('teams')->restrictOnDelete();
            $table->foreignId('competition_id')->constrained('competitions')->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->unsignedTinyInteger('percentage');
            $table->unsignedBigInteger('shortfall');
            $table->json('starters');
            $table->json('reserves');
            $table->string('status', 16);
            $table->foreignId('order_id')->nullable()->unique()->constrained('orders')->restrictOnDelete();
            $table->uuid('participant_id')->nullable()->unique();
            $table->foreign('participant_id')->references('id')->on('participants')->restrictOnDelete();
            $table->timestamp('expires_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('team_competition_gateway_intents')->whereNotNull('order_id')->exists()) {
            throw new \RuntimeException('Preserve gateway intent history.');
        }
        Schema::dropIfExists('team_competition_gateway_intents');
    }
};

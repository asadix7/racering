<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('team_competition_award_funds', function (Blueprint $table) {
            $table->foreignId('competition_id')->primary()->constrained('competitions')->restrictOnDelete();
            $table->foreignId('organizer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('debit_id')->unique()->constrained('wallet_transactions')->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->json('prizes');
            $table->string('status', 16);
            $table->timestamps();
        });
        Schema::create('team_competition_award_distributions', function (Blueprint $table) {
            $table->foreignId('competition_id')->primary()->constrained('competitions')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->json('allocation');
            $table->json('transactions');
            $table->unsignedBigInteger('amount');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('team_competition_award_funds')->exists() || DB::table('team_competition_award_distributions')->exists()) {
            throw new \RuntimeException('Preserve award funding and distribution history.');
        }
        Schema::dropIfExists('team_competition_award_distributions');
        Schema::dropIfExists('team_competition_award_funds');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('team_competition_settlements', function (Blueprint $table) {
            $table->foreignId('competition_id')->primary()->constrained('competitions')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('policy', 32);
            $table->text('reason');
            $table->unsignedBigInteger('amount')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
        Schema::table('team_competition_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('settlement_amount')->default(0);
            $table->foreignId('settlement_refund_id')->nullable()->unique()->constrained('wallet_transactions')->restrictOnDelete();
            $table->foreignId('team_settlement_refund_id')->nullable()->unique()->constrained('team_wallet_entries')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('team_competition_settlements')->exists()) {
            throw new \RuntimeException('Preserve settlement history.');
        }
        Schema::table('team_competition_payments', function (Blueprint $table) {
            $table->dropForeign(['settlement_refund_id']);
            $table->dropForeign(['team_settlement_refund_id']);
            $table->dropUnique(['settlement_refund_id']);
            $table->dropUnique(['team_settlement_refund_id']);
            $table->dropColumn(['settlement_amount', 'settlement_refund_id', 'team_settlement_refund_id']);
        });
        Schema::dropIfExists('team_competition_settlements');
    }
};

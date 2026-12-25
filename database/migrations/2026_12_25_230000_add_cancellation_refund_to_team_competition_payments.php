<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('team_competition_payments', function (Blueprint $table) {
            $table->foreignId('cancellation_refund_id')->nullable()->unique()
                ->constrained('wallet_transactions')->restrictOnDelete();
            $table->unsignedBigInteger('cancellation_refunded_amount')->default(0);
            $table->foreignId('canceled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('canceled_at')->nullable();
        });
        Schema::create('team_competition_cancellations', function (Blueprint $table) {
            $table->foreignId('competition_id')->primary()->constrained('competitions')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->text('reason');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('team_competition_cancellations')->exists()
            || DB::table('team_competition_payments')->whereNotNull('canceled_at')->exists()) {
            throw new \RuntimeException('Preserve team cancellation history.');
        }
        Schema::dropIfExists('team_competition_cancellations');
        Schema::table('team_competition_payments', function (Blueprint $table) {
            $table->dropForeign(['cancellation_refund_id']);
            $table->dropForeign(['canceled_by']);
            $table->dropUnique(['cancellation_refund_id']);
            $table->dropColumn(['cancellation_refund_id', 'cancellation_refunded_amount', 'canceled_by', 'canceled_at']);
        });
    }
};

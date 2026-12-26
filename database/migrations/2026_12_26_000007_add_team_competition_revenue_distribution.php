<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('team_competition_settlements', function (Blueprint $table) {
            $table->foreignId('organizer_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('platform_bps')->nullable();
            $table->unsignedBigInteger('organizer_amount')->default(0);
            $table->unsignedBigInteger('platform_amount')->default(0);
            $table->foreignId('organizer_credit_id')->nullable()->unique()->constrained('wallet_transactions')->restrictOnDelete();
            $table->unsignedBigInteger('platform_income_id')->nullable()->unique();
        });
    }

    public function down(): void
    {
        if (DB::table('team_competition_settlements')->where('policy', 'organizer_revenue')->exists()) {
            throw new \RuntimeException('Preserve revenue settlement history.');
        }
        Schema::table('team_competition_settlements', function (Blueprint $table) {
            $table->dropForeign(['organizer_id']);
            $table->dropForeign(['organizer_credit_id']);
            $table->dropUnique(['organizer_credit_id']);
            $table->dropUnique(['platform_income_id']);
            $table->dropColumn(['organizer_id', 'platform_bps', 'organizer_amount', 'platform_amount', 'organizer_credit_id', 'platform_income_id']);
        });
    }
};

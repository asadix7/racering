<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('team_competition_award_funds', function (Blueprint $table) {
            $table->foreignId('refund_id')->nullable()->unique()->constrained('wallet_transactions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('team_competition_award_funds')->whereNotNull('refund_id')->exists()) {
            throw new \RuntimeException('Preserve award refund history.');
        }
        Schema::table('team_competition_award_funds', function (Blueprint $table) {
            $table->dropForeign(['refund_id']);
            $table->dropUnique(['refund_id']);
            $table->dropColumn('refund_id');
        });
    }
};

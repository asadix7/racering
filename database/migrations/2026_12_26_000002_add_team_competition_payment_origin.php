<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('team_competition_payments', function (Blueprint $table) {
            $table->dropForeign(['debit_id']);
        });
        Schema::table('team_competition_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('debit_id')->nullable()->change();
        });
        Schema::table('team_competition_payments', function (Blueprint $table) {
            $table->foreign('debit_id')->references('id')->on('wallet_transactions')->restrictOnDelete();
            $table->string('source_kind', 16)->default('personal');
            $table->foreignId('source_team_id')->nullable()->constrained('teams')->restrictOnDelete();
            $table->foreignId('team_debit_id')->nullable()->unique()->constrained('team_wallet_entries')->restrictOnDelete();
            $table->foreignId('team_refund_id')->nullable()->unique()->constrained('team_wallet_entries')->restrictOnDelete();
            $table->foreignId('team_cancellation_refund_id')->nullable()->unique()->constrained('team_wallet_entries')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('team_competition_payments')->where(fn ($query) => $query->where('source_kind', '!=', 'personal')->orWhereNull('debit_id'))->exists()) {
            throw new \RuntimeException('Preserve team-funded payment history.');
        }
        Schema::table('team_competition_payments', function (Blueprint $table) {
            foreach (['source_team_id', 'team_debit_id', 'team_refund_id', 'team_cancellation_refund_id'] as $column) {
                $table->dropForeign([$column]);
            }
            foreach (['team_debit_id', 'team_refund_id', 'team_cancellation_refund_id'] as $column) {
                $table->dropUnique([$column]);
            }
            $table->dropColumn(['source_kind', 'source_team_id', 'team_debit_id', 'team_refund_id', 'team_cancellation_refund_id']);
        });
        Schema::table('team_competition_payments', function (Blueprint $table) {
            $table->dropForeign(['debit_id']);
        });
        Schema::table('team_competition_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('debit_id')->nullable(false)->change();
        });
        Schema::table('team_competition_payments', function (Blueprint $table) {
            $table->foreign('debit_id')->references('id')->on('wallet_transactions')->restrictOnDelete();
        });
    }
};

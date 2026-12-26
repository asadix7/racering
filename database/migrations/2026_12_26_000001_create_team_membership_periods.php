<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_membership_periods', function (Blueprint $table) {
            $table->id();
            // The live membership row may be removed; its historical identity must survive.
            $table->unsignedBigInteger('membership_id');
            $table->unsignedBigInteger('team_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('tariff_revision_id');
            $table->unsignedBigInteger('previous_period_id')->default(0);
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('debit_id');
            $table->unsignedBigInteger('credit_id');
            $table->string('operation_key', 48);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->timestamp('created_at')->nullable();

            $table->unique(['team_id', 'user_id', 'operation_key'], 'tmp_operation_unique');
            $table->unique(['membership_id', 'previous_period_id'], 'tmp_chain_unique');
            $table->index(['membership_id', 'id'], 'tmp_latest_index');
            $table->unique('debit_id', 'tmp_debit_unique');
            $table->unique('credit_id', 'tmp_credit_unique');
            $table->index('user_id', 'tmp_user_index');
            $table->index('tariff_revision_id', 'tmp_tariff_index');
            $table->foreign('team_id', 'tmp_team_fk')->references('id')->on('teams')->restrictOnDelete();
            $table->foreign('user_id', 'tmp_user_fk')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('tariff_revision_id', 'tmp_tariff_fk')->references('id')->on('team_setting_revisions')->restrictOnDelete();
            $table->foreign('debit_id', 'tmp_debit_fk')->references('id')->on('wallet_transactions')->restrictOnDelete();
            $table->foreign('credit_id', 'tmp_credit_fk')->references('id')->on('team_wallet_entries')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('team_membership_periods')->exists()) {
            throw new RuntimeException('Preserve paid membership history before rollback.');
        }

        Schema::drop('team_membership_periods');
    }
};

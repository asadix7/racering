<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gift_wallet_transactions', function (Blueprint $table) {
            $table->id();
            // Historical journal: do not change existing user deletion semantics.
            $table->unsignedBigInteger('user_id');
            $table->bigInteger('delta');
            $table->decimal('balance_before', 18, 6);
            $table->decimal('balance_after', 18, 6);
            $table->string('kind', 32);
            $table->string('reference', 100);
            $table->string('operation_key', 100);
            $table->timestamp('created_at')->nullable();
            $table->unique(['user_id', 'operation_key'], 'gwt_user_operation_unique');
            $table->index(['user_id', 'id'], 'gwt_user_history_index');
        });
    }

    public function down(): void
    {
        if (DB::table('gift_wallet_transactions')->exists()) {
            throw new \RuntimeException('Refusing to delete gift wallet financial history.');
        }

        Schema::dropIfExists('gift_wallet_transactions');
    }
};

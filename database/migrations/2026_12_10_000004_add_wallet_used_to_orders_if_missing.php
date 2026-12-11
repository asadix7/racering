<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Repair migration: `orders.wallet_used`, the wallet part of a combined payment.
 *
 * INFERRED from model/controller usage; no production schema dump was available.
 * Compare with production before relying on these definitions. Guarded, so it does
 * nothing where the schema already exists.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('orders', 'wallet_used')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->bigInteger('wallet_used')->default(0);
            });
        }
    }

    public function down(): void
    {
        // intentionally empty: this may not have created anything, so it must not drop anything
    }
};

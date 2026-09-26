<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddGiftWithdrawToOrdersTable extends Migration
{
    /**
     * Amount taken from the gift wallet for an order (used by WalletPayment / User::getGiftWallet).
     * Guarded: the column already exists on databases where it was added by hand.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('orders', 'gift_withdraw')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->bigInteger('gift_withdraw')->default(0)->after('real_amount');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Intentionally left as a no-op: on databases where the column pre-dated this migration,
        // dropping it would lose data.
    }
}

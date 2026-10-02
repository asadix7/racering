<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddWalletShareToOrdersTable extends Migration
{
    /**
     * Part of a gateway order paid from the user's wallet (combined wallet + online payment).
     * It is deducted from the wallet in the gateway callback, once the online part is verified.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('orders', 'wallet_share')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->bigInteger('wallet_share')->default(0)->after('gift_withdraw');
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
        if (Schema::hasColumn('orders', 'wallet_share')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('wallet_share');
            });
        }
    }
}

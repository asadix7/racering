<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWalletTransactionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->decimal('amount', 15, 2); // مقدار تراکنش
            $table->string('description',350)->index();
            $table->text('data');
            $table->smallInteger('type');

            // تعریف دستی ستون‌های مورفیک
            $table->string('transactionable_type');
            $table->unsignedBigInteger('transactionable_id');

            // ایجاد ایندکس با نام کوتاه‌تر
            $table->index(['transactionable_type', 'transactionable_id'], 'trans_type_id_index');

            $table->timestamps();

            // تعریف رابطه کلید خارجی
            $table->foreign('user_id', 'user_wallet_transactions')->references('id')->on('users')->onDelete('cascade');
        });
    }


    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('wallet_transactions');
    }
}

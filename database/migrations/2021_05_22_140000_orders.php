<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Orders extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id(); // آیدی عددی
            $table->char('payment_id', 32)->index(); // شناسه پرداخت
            $table->unsignedBigInteger('user_id'); // آیدی کاربر
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');// آیدی کاربر
            $table->unsignedBigInteger('payed'); // مبلغی که باید سمت درگاه بره
            $table->unsignedBigInteger('real_amount'); // مبلغ اصلی تراکنش بدون احساب کد تخفیف
            $table->string('payed_for')->nullable(); // نوع محصول خریداری شده
            $table->unsignedBigInteger('payed_for_id')->nullable(); // آیدی محصول خریداری شده
            $table->string('discount_type',350)->nullable(); // نوع کد تخفیف
            $table->unsignedBigInteger('discount')->nullable(); // تخفیف حساب شده
            $table->string('driver')->nullable(); // درگاه استفاده شده
            $table->unsignedTinyInteger('status')->default(1); // وضعیت پرداخت
            $table->text('invoice_details')->nullable(); // اطلاعات قبل از پرداخت
            $table->string('transaction_id')->nullable(); // شناسه تراکنش (درگاه)
            $table->text('transaction_result')->nullable(); // نتیجه پرداخت
            $table->timestamps();//زمان ثبت سفارش
        });
    }
    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('orders');
    }
}

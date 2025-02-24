<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Orderables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('orderables', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id();//آیدی عددی
            $table->unsignedBigInteger('order_id'); // آیدی پرداخت
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->morphs('orderable'); // روابط polymorphic
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('orderables');
    }
}

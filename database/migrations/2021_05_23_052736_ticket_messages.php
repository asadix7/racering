<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class TicketMessages extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id(); // آیدی عددی
            $table->unsignedBigInteger('ticket_id'); // آیدی تیکت
            $table->foreign('ticket_id')->references('id')->on('tickets')->onDelete('cascade');// آیدی تیکت
            $table->unsignedBigInteger('user_id'); // آیدی کاربر
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade'); // از کاربر
            $table->text('content'); // محتوای پیام
            $table->timestamps();//زمان ارسال تیکت
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('ticket_messages');
    }
}

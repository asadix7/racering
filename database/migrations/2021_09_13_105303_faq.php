<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Faq extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('faq', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id(); // آیدی عددی
            $table->string('slug')->nullable()->unique(); // اسلاگ
            $table->text('question')->nullable(); // پرسش
            $table->text('answer')->nullable(); // پاسخ
            $table->unsignedBigInteger('user_id')->nullable(); // از کاربر
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->unsignedBigInteger('responder_id')->nullable(); // آیدی کاربر پاسخگو
            $table->foreign('responder_id')->references('id')->on('users')->onDelete('cascade');
            $table->unsignedTinyInteger('status')->default(1); // وضعیت 0 => رد شده | 1 => در انتظار بررسی | 2 => منتشر شده
            $table->unsignedTinyInteger('important')->default(0); // سوال پرتکرار
            $table->timestamps();// زمان ایجاد تیکت
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('faq');
    }
}

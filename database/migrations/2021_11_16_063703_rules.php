<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Rules extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('rules', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id(); // آیدی عددی
            $table->string('slug')->nullable()->unique(); // اسلاگ
            $table->text('title'); // عنوان
            $table->text('content')->nullable(); // پاسخ
            $table->unsignedBigInteger('user_id')->nullable(); // کاربر نویسنده
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            $table->unsignedTinyInteger('status')->default(0); // وضعیت 0 => پیش نویس | 1 => منتشر شده
            $table->timestamps();// زمان ایجاد و آپدیت
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('rules');
    }
}

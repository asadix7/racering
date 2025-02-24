<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Events extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('events', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id(); // آیدی عددی
            $table->unsignedBigInteger('user_id')->nullable();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade'); //سازنده ایونت
            $table->string('title'); //عنوان ایونت
            $table->text('eventPicture')->nullable(); // عکس ایونت
            $table->text('content')->nullable(); // توضیحات بازی
            $table->string('excerpt')->nullable(); // توضیحات کوتاه بازی
            $table->string('slug')->unique(); // آیدی اختصاصی
            $table->timestamps(); // زمان ایجاد
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('events');
    }
}

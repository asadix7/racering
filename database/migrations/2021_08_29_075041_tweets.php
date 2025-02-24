<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Tweets extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('tweets', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id(); // آیدی
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->foreign('parent_id')->references('id')->on('tweets')->cascadeOnDelete();
            $table->unsignedBigInteger('from_id'); // آیدی کاربر فرستنده
            $table->foreign('from_id')->references('id')->on('users')->onDelete('cascade'); // آیدی کاربر فرستنده
            $table->unsignedBigInteger('to_id');// آیدی دیوار کاربر
            $table->foreign('to_id')->references('id')->on('users')->onDelete('cascade');// آیدی دیوار کاربر
            $table->string('title')->nullable(); // عنوان پست
            $table->string('type'); // نوع پیام (متنی ، عکس ، ویدیو و ...)
            $table->text('content'); // محتوای تویت
            $table->unsignedTinyInteger('publish')->default(1); //وضعیت انتشار
            $table->timestamps(); //زمان انتشار تویت
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('tweets');
    }
}

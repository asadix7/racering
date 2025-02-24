<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Games extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('games', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id(); // آیدی عددی
            $table->string('name'); // نام بازی
            $table->string('faName')->nullable(); // نام فارسی بازی
            $table->unsignedTinyInteger('publish')->default(0); //وضعیت انتشار
            $table->string('slug')->unique(); //اسلاگ برای لینک
            $table->text('excerpt')->nullable(); // توضیحات کوتاه بازی
            $table->text('content')->nullable(); // توضیحات بازی
            $table->text('gamePictures')->nullable(); // عکس بازی
            $table->text('rankingData')->nullable(); // تعیین امتیازات رنگینک برای بازی ها
            $table->unsignedBigInteger('user_id')->nullable();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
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
        Schema::dropIfExists('games');
    }
}

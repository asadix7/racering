<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Pages extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id(); // آیدی عددی
            $table->string('title'); // عنوان صفحه
            $table->string('slug')->unique(); //اسلاگ صفحه
            $table->unsignedBigInteger('user_id'); // آیدی کاربر ایجاد کننده
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');// کاربر ایجاد کننده
            $table->json('pagePictures')->nullable(); // تصاویر صفحه
            $table->text('content')->nullable(); // محتوای صفحه
            $table->string('excerpt')->nullable(); // توضیحات کوتاه پست
            $table->unsignedTinyInteger('is_custom')->default(0); // پیروی کردن یا نکردن از قالب اصلی
            $table->unsignedTinyInteger('publish')->default(0); //وضعیت انتشار
            $table->timestamps(); //زمان انتشار پست
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('pages');
    }
}

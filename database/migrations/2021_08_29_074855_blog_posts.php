<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class BlogPosts extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('blog_posts', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id(); // آیدی عددی
            $table->string('title'); // عنوان پست
            $table->string('slug')->unique(); //اسلاگ پست
            $table->unsignedBigInteger('user_id'); // آیدی کاربر ایجاد کننده
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');// کاربر ایجاد کننده
            $table->json('postPictures')->nullable(); // تصاویر پست
            $table->text('content')->nullable(); // محتوای پست
            $table->text('user_tags')->nullable(); // کاربران تگ شده
            $table->string('excerpt')->nullable(); // توضیحات کوتاه پست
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
        Schema::dropIfExists('blog_posts');
    }
}

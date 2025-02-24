<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Comments extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id(); // آیدی عددی
            $table->unsignedBigInteger('user_id'); // آیدی کاربر نویسنده
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');// کاربر نویسنده
            $table->unsignedBigInteger('parent_id')->nullable(); // کامنت پدر
            $table->string('title')->nullable(); // عنوان کامنت
            $table->text('content')->nullable(); // محتوای کامنت
            $table->text('user_tags')->nullable(); // کاربران تگ شده
            $table->morphs('commentable'); // روابط polymorphic
            $table->unsignedTinyInteger('publish')->default(0); //وضعیت انتشار
            $table->timestamps(); //زمان انتشار کامنت
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('comments');
    }
}

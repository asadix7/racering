<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Categories extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id(); // آیدی عددی
            $table->string('name'); // نام دسته بندی
            $table->string('slug'); // نامک دسته بندی
            $table->integer('parent_id')->nullable(); // زیر دسته
            $table->text('description')->nullable(); //توضیحات دسته
            $table->unsignedBigInteger('user_id')->nullable(); // کاربر سازنده
            $table->string('type')->nullable(); // دسته بندی مربوط به ...
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->timestamps(); // زمان ایجاد دسته بندی
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('categories');
    }
}

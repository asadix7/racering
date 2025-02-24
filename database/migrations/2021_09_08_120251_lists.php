<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Lists extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('lists', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id(); // آیدی عددی
            $table->string('name'); // نام فهرست
            $table->string('menu_id')->nullable()->unique(); // آیدی فهرست
            $table->integer('parent_id')->nullable(); // منوی والد
            $table->text('url')->nullable(); // لینک آیتم فهرست
            $table->unsignedBigInteger('user_id'); // کاربر سازنده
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
        Schema::dropIfExists('lists');
    }
}

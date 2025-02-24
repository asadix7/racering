<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Media extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('media', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->uuid('id')->primary(); // آیدی
            $table->unsignedBigInteger('user_id')->references('id')->on('users')->onDelete('set null'); // آیدی آپلود کننده
            $table->string('name'); // نام فایل
            $table->string('description')->nullable(); // توضیحات فایل
            $table->string('type')->nullable(); // نوع فایل
            $table->text('path')->nullable(); // مسیر فایل
            $table->timestamps();//زمان
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        //
    }
}

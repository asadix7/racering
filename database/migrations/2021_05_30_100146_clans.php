<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Clans extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('clans', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id(); // آیدی عددی
            $table->string('name'); //نام کلن
            $table->string('description')->nullable();//توضیحات کلن
            $table->string('region')->nullable(); //ریجن کلن
            $table->text('clanPicture')->nullable(); // تصویر کلن
            $table->unsignedBigInteger('creator_id')->nullable(); // سازنده کلن
            $table->bigInteger('ranking')->default(0);//رنک کلن
            $table->foreign('creator_id')->references('id')->on('users')->onDelete('cascade');
            $table->timestamps(); //زمان ایجاد تیم
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('clans');
    }
}

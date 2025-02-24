<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Tickets extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id(); // آیدی عددی
            $table->string('subject'); // عنوان تیکت
            $table->unsignedBigInteger('user_id'); // کاربر سازنده
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->unsignedBigInteger('competition_id')->nullable(); // کاربر سازنده
            $table->foreign('competition_id')->references('id')->on('competitions')->onDelete('set null');
            $table->unsignedTinyInteger('status')->default(1); // وضعیت تیکت
            $table->timestamps();// زمان ایجاد تیکت
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('tickets');
    }
}

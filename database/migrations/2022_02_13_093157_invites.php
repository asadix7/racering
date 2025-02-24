<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Invites extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('invites', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->uuid('id')->primary(); // آیدی عددی
            $table->unsignedBigInteger('user_id')->references('id')->on('users')->onDelete('cascade'); // آیدی دعوت کننده
            $table->unsignedBigInteger('competition_id')->references('id')->on('competitions')->onDelete('cascade'); // آیدی مسابقه
            $table->morphs('invited'); // کاربر / تیم دعوت شده
            $table->tinyInteger('status')->default(1); // وضعیت دعوتنامه
            $table->timestamps();//زمان ارسال / آپدیت دعوتنامه
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('invites');
    }
}

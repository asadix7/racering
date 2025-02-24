<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EmailFeed extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('email_feed', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id();// آیدی
            $table->string('email')->unique(); // ایمیل کاربر
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('email_feed');
    }
}

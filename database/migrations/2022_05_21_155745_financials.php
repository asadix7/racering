<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Financials extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('financials', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id(); // آیدی عددی
            $table->unsignedBigInteger('user_id')->references('id')->on('users')->onDelete('cascade'); // آیدی کاربر
            $table->morphs('financialable'); // سفارش / بلوکه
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
        //
    }
}

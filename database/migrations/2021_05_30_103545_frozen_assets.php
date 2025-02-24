<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class FrozenAssets extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('frozen_assets', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id(); // آیدی عددی
            $table->unsignedBigInteger('user_id'); // آیدی کاربر
            $table->unsignedBigInteger('competition_id')->nullable(); // آیدی مسابقه
            $table->string('amount')->default('0'); // مبلغ بلوکه شده
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('competition_id')->references('id')->on('competitions')->onDelete('cascade');
            $table->unsignedTinyInteger('status')->default(1); // وضعیت پرداخت
            $table->string('type')->nullable(); // دلیل بلوکه شدن
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('frozen_assets');
    }
}

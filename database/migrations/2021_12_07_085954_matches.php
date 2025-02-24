<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Matches extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('matches', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->uuid('id')->primary(); // آیدی عددی
            $table->unsignedBigInteger('competition_id'); // آیدی مسابقه
            $table->foreign('competition_id')->references('id')->on('competitions')->onDelete('cascade');
            $table->unsignedTinyInteger('step')->nullable(); // مرحله مربوطه
            $table->uuid('host_id')->nullable();
            $table->string('host_score')->nullable();// امتیاز میزبان
            $table->uuid('guest_id')->nullable();
            $table->string('guest_score')->nullable();// امتیاز میهمان
            $table->string('winner')->nullable()->comment('Host Or Guest Or Tie');// برنده نهایی
            $table->unsignedTinyInteger('status')->default(1); // حالت شروع شده و ...
            $table->dateTime('start_at')->nullable(); // زمان شروع
            $table->dateTime('end_at')->nullable(); // زمان پایان
            $table->boolean('is_final')->default(0);
            $table->timestamps();//زمان ارسال تیکت
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('matches');
    }
}

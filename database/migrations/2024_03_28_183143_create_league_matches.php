<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLeagueMatches extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('league_matches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('competition_id');
            $table->foreign('competition_id')->references('id')->on('competitions')->onDelete('cascade');
            $table->unsignedBigInteger('league_weeks_id'); // اضافه کردن شناسه مسابقه گروهی
            $table->foreign('league_weeks_id')->references('id')->on('league_weeks')->onDelete('cascade');
            $table->uuid('host_id');
            $table->foreign('host_id')->references('id')->on('participants')->onDelete('cascade');
            $table->string('host_score')->nullable();// امتیاز میزبان

            $table->uuid('guest_id');
            $table->foreign('guest_id')->references('id')->on('participants')->onDelete('cascade');
            $table->string('guest_score')->nullable();// امتیاز میهمان
            $table->string('winner')->nullable()->comment('Host Or Guest Or Tie');// برنده نهایی
            $table->unsignedTinyInteger('status')->default(1); // حالت شروع شده و ...

            $table->dateTime('start_at')->nullable();
            $table->dateTime('end_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('league_matches');
    }
}

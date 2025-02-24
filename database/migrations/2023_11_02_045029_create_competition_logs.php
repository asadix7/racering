<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCompetitionLogs extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('competition_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('competition_id')->index(); // اضافه کردن فیلد comment_id
            $table->unsignedBigInteger('type')->index(); // اضافه کردن فیلد comment_id
            $table->text('data');
            $table->foreign('competition_id')->references('id')->on('competitions')->onDelete('cascade');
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
        Schema::dropIfExists('competition_logs');
    }
}

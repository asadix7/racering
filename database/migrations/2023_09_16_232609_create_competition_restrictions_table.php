<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCompetitionRestrictionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('competition_restrictions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('competition_id');
            $table->integer('min_age')->nullable();
            $table->integer('max_age')->nullable();
            $table->unsignedTinyInteger('gender')->nullable();
            $table->integer('province')->nullable();
            $table->integer('city')->nullable();
            $table->integer('ranking_from')->nullable();
            $table->integer('ranking_to')->nullable();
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
        Schema::dropIfExists('competition_restrictions');
    }
}

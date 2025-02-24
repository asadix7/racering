<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Consoleables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('consolables', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('console_id');
            $table->foreign('console_id')->references('id')->on('consoles')->onDelete('cascade');
            $table->morphs('consolable');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('consolables');
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBlocksTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('blocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('blocker_id');
            $table->unsignedBigInteger('blocked_id');
            $table->foreign('blocker_id')->references('id')->on('users')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('blocked_id')->references('id')->on('users')->cascadeOnUpdate()->cascadeOnDelete();
            $table->unique(['blocker_id', 'blocked_id']);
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
        Schema::dropIfExists('blocks');
    }
}

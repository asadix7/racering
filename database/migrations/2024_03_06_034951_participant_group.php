<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ParticipantGroup extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('participant_group', function (Blueprint $table) {
            $table->id();
            $table->uuid('participant_id');
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

            $table->unsignedInteger('rank')->nullable();
            $table->boolean('allow_to_go_next_step')->nullable();
            $table->unsignedBigInteger('group_id'); // استفاده از group_id به جای group_name
            $table->foreign('participant_id')->references('id')->on('participants')->onDelete('cascade');
            $table->foreign('group_id')->references('id')->on('competition_groups')->onDelete('cascade');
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
        Schema::dropIfExists('participant_group');
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A result a player submits waits here until the opponent accepts (it becomes the match result)
// or rejects it (the rejecting player may then file a complaint)
class CreateMatchResultProposalsTable extends Migration
{
    public function up()
    {
        Schema::create('match_result_proposals', function (Blueprint $table) {
            $table->id();
            $table->string('matchable_id');
            $table->string('matchable_type');
            $table->unsignedBigInteger('competition_id')->index();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('responder_id')->nullable();
            $table->unsignedSmallInteger('host_score')->nullable();
            $table->unsignedSmallInteger('guest_score')->nullable();
            $table->string('winner', 64);
            $table->unsignedTinyInteger('status')->default(0); // 0 pending, 1 accepted, 2 rejected
            $table->timestamps();

            $table->index(['matchable_type', 'matchable_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('match_result_proposals');
    }
}

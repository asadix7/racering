<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateComplaintsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('competition_id');
            $table->unsignedBigInteger('ticket_id')->nullable();
            $table->unsignedBigInteger('competitor_user_id');

            $table->string('status');
            $table->timestamps();

            // Morph relation to matches tables
            $table->string('matchable_id');  // تغییر نوع matchable_id به string
            $table->string('matchable_type');  // نوع matchable_type به صورت string می‌ماند

            $table->index(['user_id', 'status']);




            $table->foreign('user_id', 'fk_complaints_user')->references('id')->on('users')->onDelete('cascade')->index();
            $table->foreign('competitor_user_id', 'fk_competitor_user')->references('id')->on('users')->onDelete('cascade')->index();
            $table->foreign('competition_id', 'fk_complaints_competition')->references('id')->on('competitions')->onDelete('cascade')->index();
            $table->foreign('ticket_id', 'fk_complaints_ticket')->references('id')->on('tickets')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('complaints');
    }
}

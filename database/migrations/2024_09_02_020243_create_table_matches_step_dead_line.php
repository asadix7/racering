<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTableMatchesStepDeadLine extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if(!Schema::hasTable("table_matches_step_dead_line")){
            Schema::create('matches_step_dead_line', function (Blueprint $table) {
                $table->id();
                $table->bigInteger("competition_id");
                $table->integer("step");
                $table->dateTime('end_at')->nullable();
                $table->timestamps();

            });
        }


    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('matches_step_dead_line');


    }
}

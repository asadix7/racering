<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCompetitionAdminsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('competition_admins')) {
            Schema::create('competition_admins', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('competition_id');
                $table->unsignedBigInteger('user_id');

                $table->foreign('competition_id')->references('id')->on('competitions')->onDelete('cascade')->index();
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade')->index();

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
        if (Schema::hasTable('competition_admins')) {
            Schema::dropIfExists('competition_admins');
        }

    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ChangeLocAgeGender extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('change_state')->default(false);
            $table->boolean('change_city')->default(false);
            $table->boolean('change_age')->default(false);
            $table->boolean('change_gender')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('change_state');
            $table->dropColumn('change_city');
            $table->dropColumn('change_age');
            $table->dropColumn('change_gender');
        });
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMissingColumnsToCompetitionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('competitions', function (Blueprint $table) {
            if (!Schema::hasColumn('competitions', 'third_place')) {
                $table->boolean('third_place')->default(0)->after('publish');
            }

            if (!Schema::hasColumn('competitions', 'is_fake')) {
                $table->boolean('is_fake')->default(0)->after('is_team');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('competitions', function (Blueprint $table) {
            $table->dropColumn(['third_place', 'is_fake']);
        });
    }
}

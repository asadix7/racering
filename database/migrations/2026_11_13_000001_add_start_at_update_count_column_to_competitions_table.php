<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The 2025_08_23_002203 migration with the same purpose was an empty stub, so on databases that never got the column
 * by hand every postponement of a competition with players crashed (penalty step) and could not be counted.
 */
class AddStartAtUpdateCountColumnToCompetitionsTable extends Migration
{
    public function up()
    {
        if (Schema::hasColumn('competitions', 'start_at_update_count')) {
            return;
        }

        Schema::table('competitions', function (Blueprint $table) {
            $table->unsignedTinyInteger('start_at_update_count')->default(0);
        });
    }

    public function down()
    {
        if (!Schema::hasColumn('competitions', 'start_at_update_count')) {
            return;
        }

        Schema::table('competitions', function (Blueprint $table) {
            $table->dropColumn('start_at_update_count');
        });
    }
}

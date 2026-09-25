<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRepostIdToTweetsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('tweets', function (Blueprint $table) {
            $table->unsignedBigInteger('repost_id')->nullable()->after('parent_id');
            $table->foreign('repost_id')->references('id')->on('tweets')->nullOnDelete();
        });
    }

    public function down()
    {
        Schema::table('tweets', function (Blueprint $table) {
            $table->dropForeign(['repost_id']);
            $table->dropColumn('repost_id');
        });
    }
}

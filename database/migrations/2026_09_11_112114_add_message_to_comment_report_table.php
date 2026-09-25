<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMessageToCommentReportTable extends Migration
{
    public function up()
    {
        Schema::table('comment_report', function (Blueprint $table) {
            $table->text('message')->nullable()->after('user_id');
        });
    }

    public function down()
    {
        Schema::table('comment_report', function (Blueprint $table) {
            $table->dropColumn('message');
        });
    }
}

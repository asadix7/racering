<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MakeCommentIdNullableInCommentReport extends Migration
{
    public function up()
    {
        // Drop the foreign key first, then change column to nullable
        Schema::table('comment_report', function (Blueprint $table) {
            $table->dropForeign(['comment_id']);
        });

        Schema::table('comment_report', function (Blueprint $table) {
            $table->unsignedBigInteger('comment_id')->nullable()->change();
        });

        Schema::table('comment_report', function (Blueprint $table) {
            $table->foreign('comment_id')->references('id')->on('comments')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::table('comment_report', function (Blueprint $table) {
            $table->dropForeign(['comment_id']);
        });

        Schema::table('comment_report', function (Blueprint $table) {
            $table->unsignedBigInteger('comment_id')->nullable(false)->change();
        });

        Schema::table('comment_report', function (Blueprint $table) {
            $table->foreign('comment_id')->references('id')->on('comments')->onDelete('cascade');
        });
    }
}

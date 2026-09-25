<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddMorphableToCommentReportTable extends Migration
{
    public function up()
    {
        Schema::table('comment_report', function (Blueprint $table) {
            $table->string('reportable_type')->nullable()->after('user_id');
            $table->unsignedBigInteger('reportable_id')->nullable()->after('reportable_type');
        });

        DB::statement("
            UPDATE comment_report
            SET reportable_type = 'App\\\\Models\\\\Comment',
                reportable_id   = comment_id
            WHERE comment_id IS NOT NULL
              AND reportable_type IS NULL
        ");
    }

    public function down()
    {
        Schema::table('comment_report', function (Blueprint $table) {
            $table->dropColumn(['reportable_type', 'reportable_id']);
        });
    }
}

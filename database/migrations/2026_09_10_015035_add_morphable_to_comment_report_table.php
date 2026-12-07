<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddMorphableToCommentReportTable extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('comment_report', 'comment_id')) {
            return;
        }

        DB::table('comment_report')
            ->whereNotNull('comment_id')
            ->whereNull('reportable_type')
            ->update([
                'reportable_type' => \App\Models\Comment::class,
                'reportable_id' => DB::raw('comment_id'),
            ]);
    }

    public function down()
    {
        // The earlier schema migration owns these columns. Preserve existing report associations.
    }
}

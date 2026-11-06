<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddApprovalAndSliderToCompetitionsTable extends Migration
{
    public function up()
    {
        Schema::table('competitions', function (Blueprint $table) {
            $table->tinyInteger('approval_status')->default(0)->after('publish'); // 0 در انتظار بررسی، 1 تایید شده، 2 رد شده
            $table->text('approval_note')->nullable()->after('approval_status');
            $table->dateTime('approved_at')->nullable()->after('approval_note');
            $table->unsignedBigInteger('approved_by')->nullable()->after('approved_at');
            $table->boolean('show_in_slider')->default(0)->after('approved_by');
            $table->integer('slider_order')->nullable()->after('show_in_slider');
        });

        // مسابقات منتشر شده فعلی تایید شده در نظر گرفته می‌شوند
        DB::table('competitions')->where('publish', 1)->update(['approval_status' => 1]);
    }

    public function down()
    {
        Schema::table('competitions', function (Blueprint $table) {
            $table->dropColumn(['approval_status', 'approval_note', 'approved_at', 'approved_by', 'show_in_slider', 'slider_order']);
        });
    }
}

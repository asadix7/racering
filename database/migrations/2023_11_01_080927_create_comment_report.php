<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCommentReport extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('comment_report', function (Blueprint $table) {
            $table->id();
/*            $table->unsignedBigInteger('comment_id')->index(); // اضافه کردن فیلد comment_id*/
            $table->unsignedBigInteger('user_id')->index(); // اضافه کردن فیلد comment_id
/*            $table->foreign('comment_id')->references('id')->on('comments')->onDelete('cascade');*/
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('comment_report');
    }
}

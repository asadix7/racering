<?php

// database/migrations/create_competition_bans_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCompetitionBansTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('competition_bans')) {
            Schema::create('competition_bans', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('competition_id');
                $table->unsignedBigInteger('creator_id'); // اضافه کردن فیلد برای شناسه سازنده بازی
                $table->text('reason');
                $table->boolean('permanent')->default(false);
                $table->timestamp('end_at')->nullable();
                $table->timestamps();

                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('competition_id')->references('id')->on('competitions')->onDelete('cascade');
                $table->foreign('creator_id')->references('id')->on('users')->onDelete('cascade'); // کلید خارجی برای شناسه سازنده بازی
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('competition_bans');
    }
}

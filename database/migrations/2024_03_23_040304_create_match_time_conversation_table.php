<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMatchTimeConversationTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('match_time_conversations', function (Blueprint $table) {
            $table->id();
            $table->morphs('matchable'); // ایجاد فیلد morphs برای مشخص کردن رابطه چند به چند
            $table->foreignUuid('participant_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->timestamp('start_at')->nullable();
            $table->integer('status')->default('0'); //0 pending 1 accept 2 reject .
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
        Schema::dropIfExists('match_time_conversations');
    }
}

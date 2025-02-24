<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Chatables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('chatables', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id();
            $table->uuid('chat_id')->nullable(); // آیدی تگ
            $table->foreign('chat_id')->references('id')->on('chats')->onDelete('set null');
            $table->morphs('chatable'); // polymorphic
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('chatables');
    }
}

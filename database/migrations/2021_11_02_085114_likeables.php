<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Likeables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('likeables', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id();
            $table->unsignedBigInteger('user_id'); // User id
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->string('action')->nullable(); // Action : like,dislike,follow,rate ...
            $table->string('value')->nullable(); // Value for rates and ...
            $table->morphs('likeable'); // روابط polymorphic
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
        Schema::dropIfExists('likeables');
    }
}

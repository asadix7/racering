<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Chats extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('chats', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->uuid('id')->primary();
            $table->string('type')->default('private'); // نوع چت
            $table->unsignedTinyInteger('status')->default(1);// وضعیت چت (0 => آرشیو شده 1 => باز)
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
        Schema::dropIfExists('chats');
    }
}

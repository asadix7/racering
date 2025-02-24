<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Countries extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id();
            $table->string('name'); // نام کشور
            $table->string('code'); // کد کشور
            $table->integer('phonecode'); // کد تلفن همراه کشور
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
        Schema::dropIfExists('countries');
    }
}

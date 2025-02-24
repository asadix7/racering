<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Categorizables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('categorizables', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id();
            $table->unsignedBigInteger('category_id'); // آیدی دسته مربوطه
            $table->foreign('category_id')->references('id')->on('categories')->onDelete('cascade');
            $table->morphs('categorizable'); // روابط polymorphic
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
        Schema::dropIfExists('categorizables');
    }
}

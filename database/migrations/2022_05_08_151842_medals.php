<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Medals extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('medals', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id();
            $table->unsignedBigInteger('competition_id'); // آیدی مسابقه
            $table->foreign('competition_id')->index()->references('id')->on('competitions')->onDelete('cascade');
            $table->uuid('participant_id'); //آیدی برنده
            $table->foreign('participant_id')->index()->references('id')->on('participants')->onDelete('cascade');
            $table->string('type')->nullable();
            $table->unsignedInteger('placement');
            $table->unsigedInteger('has_prize');
            $table->timestamps();
            $table->index(["placement", "has_prize"]);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('medals');
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCompetitionDiscountCodesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('competition_discount_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->float('amount');
            $table->integer('status')->default(0)->index(); // عدد بدون کوتیشن
            $table->unsignedBigInteger('competition_id');
            $table->unsignedBigInteger('user_id');

            // اضافه کردن نام مشخص برای کلید خارجی competition_id
            $table->foreign('competition_id', 'competition_discount_codes_competition_id_foreign')
                ->references('id')->on('competitions')->onDelete('cascade');

            // اضافه کردن نام مشخص برای کلید خارجی user_id
            $table->foreign('user_id', 'competition_discount_codes_user_id_foreign')
                ->references('id')->on('users')->onDelete('cascade');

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
        Schema::dropIfExists('competition_discount_codes');
    }
}

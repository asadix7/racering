<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Competitions extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('competitions', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id(); // آیدی عددی
            $table->unsignedBigInteger('country_id')->nullable();
            $table->foreign('country_id')->references('id')->on('countries')->onDelete('set null'); //کشور مسابقه مربوطه
            $table->unsignedBigInteger('province_id')->nullable();
            $table->foreign('province_id')->references('id')->on('provinces')->onDelete('set null'); //استان مسابقه مربوطه
            $table->unsignedBigInteger('city_id')->nullable();
            $table->foreign('city_id')->references('id')->on('cities')->onDelete('set null'); //شهر مسابقه مربوطه
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('game_id')->nullable();
            $table->unsignedBigInteger('event_id')->nullable();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade'); //کاربر سازنده
            $table->foreign('game_id')->references('id')->on('games')->onDelete('set null'); // عضو بازی
            $table->foreign('event_id')->references('id')->on('events')->onDelete('set null'); // عضو ایونت
            $table->string('title'); //عنوان مسابقه
            $table->text('content')->nullable(); // توضیحات بازی
            $table->string('excerpt')->nullable(); // توضیحات کوتاه بازی
            $table->string('slug')->unique(); //آیدی اختصاصی
            $table->string('entry_price')->default(0); // هزینه ورودی
            $table->string('type'); // نوع حذفی
            $table->tinyInteger('status')->default(0); // حالت تایید نشده ، شروع شده و ...
            $table->unsignedBigInteger('capacity')->nullable(); // ظرفیت شرکت کننده
            $table->string('address')->nullable(); // آدرس محل برگذاری (درصورت آفلاین بودن)
            $table->boolean('publish'); // قابل نمایش بودن
            $table->boolean('is_online'); // نوع حضوری یا آنلاین
            $table->boolean('is_public'); //نوع دسترسی
            $table->boolean('is_team'); // نوع تیمی یا انفرادی
            $table->dateTime('start_at')->nullable(); // زمان شروع
            $table->dateTime('end_at')->nullable(); //زمان پایان
            $table->timestamps(); // زمان ساخت و تغییر
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('competitions');
    }
}

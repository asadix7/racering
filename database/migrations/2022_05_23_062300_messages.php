<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Messages extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->uuid('id')->primary();
            $table->uuid('chat_id')->nullable(); // آیدی تگ
            $table->foreign('chat_id')->references('id')->on('chats')->onDelete('set null');
            $table->unsignedBigInteger('from_id'); // آیدی ارسال کننده پیام
            $table->string('from_type'); // نوع ارسال کننده پیام
            $table->string('contentType'); // نوع پیام (متنی ، عکس ، ویدیو و ...)
            $table->unsignedBigInteger('reply_id')->nullable();// آیدی ریپلای مسیج
            $table->tinyInteger('seen')->default(0);// وضعیت سین
            $table->text('message');// محتوای پیام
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
        Schema::dropIfExists('messages');
    }
}

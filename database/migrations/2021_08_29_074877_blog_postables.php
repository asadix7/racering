<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class BlogPostables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('blog_postables', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id();
            $table->unsignedBigInteger('blog_post_id'); // آیدی پست
            $table->foreign('blog_post_id')->references('id')->on('blog_posts')->onDelete('cascade');
            $table->morphs('blog_postable'); // روابط polymorphic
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
        //
    }
}

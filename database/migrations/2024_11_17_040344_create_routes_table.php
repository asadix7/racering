<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRoutesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('privileges', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); //
            $table->string('uri'); //
            $table->string('method'); // متد HTTP (GET, POST, PUT, DELETE)
            $table->string('prefix')->nullable();
            $table->string('label');
            $table->boolean('is_menu')->default(0);
            $table->integer('parent_id')->default(0);
            $table->integer('priority')->default(0);
            $table->text('description');
            $table->unsignedBigInteger('permission_id')->index(); // اضافه کردن فیلد order_id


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
        Schema::dropIfExists('privileges');
    }
}

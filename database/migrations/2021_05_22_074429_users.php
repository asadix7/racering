<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Users extends Migration
{
    /**
     * Run the migrations.
     *
     * @return //$table->foreign
     */
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->charset = 'utf8mb4'; // نوع جدول
            $table->id(); // آیدی عددی
            $table->string('phone')->unique()->nullable(); // شماره تلفن کاربر
            $table->string('email')->unique()->nullable(); // ایمیل کاربر
            $table->string('username')->unique(); // نام کاربری
            $table->string('fname')->nullable(); // نام
            $table->string('lname')->nullable(); // نام خانوادگی
            $table->string('provider')->default('Local'); // نام شبکه اجتماعی وارد شده
            $table->string('displayName')->nullable(); // نام نمایشی
            $table->timestamp('phone_verified_at')->nullable(); //زمان آخرین اعتبارسنجی شماره تلفن
            $table->timestamp('email_verified_at')->nullable(); // زمان فعالسازی ایمیل
            $table->string('password'); // رمزعبور کاربر
            $table->unsignedBigInteger('country_id')->nullable();//کشور
            $table->foreign('country_id')->references('id')->on('countries')->onDelete('set null');
            $table->unsignedBigInteger('province_id')->nullable();//استان
            $table->foreign('province_id')->references('id')->on('provinces')->onDelete('set null');
            $table->unsignedBigInteger('city_id')->nullable();//شهر
            $table->foreign('city_id')->references('id')->on('cities')->onDelete('set null');
            $table->date('birthday')->nullable();// تاریخ تولد
            $table->tinyInteger('type')->default(2); // سطح کاربری
            $table->tinyInteger('gender')->default(0); // جنسیت کاربر
            $table->text('joined_teams')->nullable(); //تیم های عضو شده
            $table->string('status')->nullable(); // استاتوس کاربر
            $table->json('socials')->nullable(); // شبکه های اجتماعی
            $table->timestamp('last_seen')->nullable(); // بررسی اخرین وضعیت آنلاین بودن
            //$table->text('skills')->nullable(); // مهارت های کاربر
            $table->unsignedBigInteger('wallet')->default(0); // کیف پول (بر حسب تومان)
            $table->string('rank')->default(0);//رنک کاربر
            $table->rememberToken(); // توکن مرا به یاد بسپار
            $table->timestamps(); // زمان ساخت و آپدیت
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return //$table->foreign
     */
    public function down()
    {
        Schema::dropIfExists('users');
    }
}

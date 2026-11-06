<?php

use App\Models\Ticket;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateCompetitionRevisionsTable extends Migration
{
    public function up()
    {
        Schema::create('competition_revisions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('competition_id');
            $table->foreign('competition_id')->references('id')->on('competitions')->onDelete('cascade');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->json('payload')->nullable(); // تغییرات فرم تنظیمات
            $table->json('media')->nullable();   // تغییرات تصاویر (حذف‌ها)
            $table->tinyInteger('status')->default(0); // 0 در انتظار، 1 تایید، 2 رد
            $table->text('admin_note')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['competition_id', 'status']);
        });

        // دپارتمان تیکت «بررسی مسابقات»
        $type = (new Ticket())->getMorphClass();
        if (!DB::table('categories')->where(['type' => $type, 'slug' => 'competition-review'])->exists()) {
            DB::table('categories')->insert([
                'name'       => 'بررسی مسابقات',
                'slug'       => 'competition-review',
                'type'       => $type,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down()
    {
        Schema::dropIfExists('competition_revisions');
        DB::table('categories')->where('slug', 'competition-review')->where('type', (new Ticket())->getMorphClass())->delete();
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPermissionsToCompetitionAdminsTable extends Migration
{
    public function up()
    {
        Schema::table('competition_admins', function (Blueprint $table) {
            $table->unsignedBigInteger('inviter_id')->nullable()->after('user_id');
            $table->json('permissions')->nullable()->after('inviter_id');
            $table->tinyInteger('status')->default(1)->after('permissions');

            $table->foreign('inviter_id')->references('id')->on('users')->nullOnDelete();
            $table->unique(['competition_id', 'user_id']);
        });
    }

    public function down()
    {
        Schema::table('competition_admins', function (Blueprint $table) {
            $table->dropUnique(['competition_id', 'user_id']);
            $table->dropForeign(['inviter_id']);
            $table->dropColumn(['inviter_id', 'permissions', 'status']);
        });
    }
}

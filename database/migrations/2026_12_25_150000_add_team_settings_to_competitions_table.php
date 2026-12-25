<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('competitions', function (Blueprint $table) {
            $table->unsignedSmallInteger('team_starter_count')->nullable();
            $table->unsignedSmallInteger('team_reserve_count')->nullable();
            $table->unsignedTinyInteger('team_refund_percentage')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('competitions', function (Blueprint $table) {
            $table->dropColumn(['team_starter_count', 'team_reserve_count', 'team_refund_percentage']);
        });
    }
};

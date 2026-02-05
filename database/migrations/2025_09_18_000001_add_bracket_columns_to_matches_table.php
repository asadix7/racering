<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            if (!Schema::hasColumn('matches', 'bracket')) {
                $table->string('bracket', 10)->default('winners')->index();
            }
            if (!Schema::hasColumn('matches', 'bracket_round')) {
                $table->unsignedTinyInteger('bracket_round')->nullable()->default(1)->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            if (Schema::hasColumn('matches', 'bracket_round')) {
                $table->dropColumn('bracket_round');
            }
            if (Schema::hasColumn('matches', 'bracket')) {
                $table->dropColumn('bracket');
            }
        });
    }
};


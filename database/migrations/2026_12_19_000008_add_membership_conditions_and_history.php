<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->json('team_membership_conditions')->nullable();
        });
        Schema::table('team_membership_events', function (Blueprint $table) {
            $table->foreignId('request_id')->nullable()->constrained('team_membership_requests')->restrictOnDelete();
            $table->json('details')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('games')->whereNotNull('team_membership_conditions')->exists()
            || DB::table('team_membership_events')->whereNotNull('request_id')->exists()
            || DB::table('team_membership_events')->whereNotNull('details')->exists()) {
            throw new RuntimeException('Cannot roll back membership conditions or event details.');
        }
        Schema::table('team_membership_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('request_id');
            $table->dropColumn('details');
        });
        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn('team_membership_conditions');
        });
    }
};

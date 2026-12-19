<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->string('membership_mode', 16)->default('invite');
            $table->json('membership_conditions')->nullable();
        });
        Schema::create('team_membership_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('kind', 16);
            $table->string('status', 16)->default('pending');
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->index(['team_id', 'user_id', 'status'], 'team_membership_requests_lookup');
        });
        Schema::create('team_membership_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('event', 32);
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('team_membership_requests')->exists()
            || DB::table('team_membership_events')->exists()
            || DB::table('teams')->where('membership_mode', '!=', 'invite')->exists()
            || DB::table('teams')->whereNotNull('membership_conditions')->exists()) {
            throw new RuntimeException('Cannot roll back membership workflow history or settings.');
        }

        Schema::drop('team_membership_events');
        Schema::drop('team_membership_requests');
        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn(['membership_mode', 'membership_conditions']);
        });
    }
};

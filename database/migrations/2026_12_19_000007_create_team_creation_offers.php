<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_creation_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained('games')->restrictOnDelete();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('member_id')->constrained('users')->restrictOnDelete();
            $table->json('attributes');
            $table->string('status', 16)->default('pending');
            $table->foreignId('team_id')->nullable()->constrained('teams')->restrictOnDelete();
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->index(['owner_id', 'game_id', 'member_id', 'status'], 'team_creation_offers_lookup');
        });
    }

    public function down(): void
    {
        if (DB::table('team_creation_offers')->exists()) {
            throw new RuntimeException('Cannot roll back team creation offers with history.');
        }

        Schema::drop('team_creation_offers');
    }
};

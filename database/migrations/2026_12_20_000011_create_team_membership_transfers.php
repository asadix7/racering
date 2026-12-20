<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_membership_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('source_team_id')->constrained('teams')->restrictOnDelete();
            $table->foreignId('target_team_id')->constrained('teams')->restrictOnDelete();
            $table->unsignedBigInteger('source_membership_id');
            $table->string('phone_digest', 64);
            $table->string('code_digest', 64)->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('status', 16)->default('sending');
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->index(['user_id', 'created_at'], 'team_transfers_rate_index');
        });
    }

    public function down(): void
    {
        if (DB::table('team_membership_transfers')->exists()) {
            throw new RuntimeException('Cannot roll back membership transfer history.');
        }
        Schema::drop('team_membership_transfers');
    }
};

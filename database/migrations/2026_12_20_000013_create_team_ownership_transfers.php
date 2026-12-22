<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_ownership_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->restrictOnDelete();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('recipient_membership_id');
            foreach (['owner', 'recipient'] as $side) {
                $table->string($side.'_phone_digest', 64);
                $table->string($side.'_code_digest', 64)->nullable();
                $table->unsignedTinyInteger($side.'_attempts')->default(0);
                $table->timestamp($side.'_confirmed_at')->nullable();
            }
            $table->string('status', 16)->default('sending');
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->index(['team_id', 'status'], 'team_ownership_pending_index');
            $table->index(['owner_id', 'created_at'], 'team_ownership_rate_index');
            $table->index(['status', 'expires_at', 'id'], 'team_ownership_expiry_index');
        });
    }

    public function down(): void
    {
        if (DB::table('team_ownership_transfers')->exists()) {
            throw new RuntimeException('Cannot remove ownership transfer history.');
        }
        Schema::drop('team_ownership_transfers');
    }
};

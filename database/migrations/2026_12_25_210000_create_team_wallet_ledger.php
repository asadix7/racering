<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('team_wallets', function (Blueprint $table) {
            $table->foreignId('team_id')->primary()->constrained('teams')->restrictOnDelete();
            $table->unsignedBigInteger('available')->default(0);
            $table->unsignedBigInteger('reserved')->default(0);
            $table->timestamps();
        });
        Schema::create('team_wallet_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('team_wallets', 'team_id')->restrictOnDelete();
            $table->string('reference', 100);
            $table->unsignedBigInteger('amount');
            $table->string('status', 16);
            $table->timestamps();
            $table->unique(['team_id', 'reference'], 'twr_reference_unique');
        });
        Schema::create('team_wallet_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('team_wallets', 'team_id')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained('team_wallet_reservations')->restrictOnDelete();
            $table->string('operation_key', 100);
            $table->string('kind', 16);
            $table->unsignedBigInteger('amount');
            $table->bigInteger('available_delta');
            $table->bigInteger('reserved_delta');
            $table->unsignedBigInteger('available_after');
            $table->unsignedBigInteger('reserved_after');
            $table->string('source_kind', 16);
            $table->foreignId('source_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('source_team_id')->nullable()->constrained('teams')->restrictOnDelete();
            $table->string('reference', 100);
            $table->timestamp('created_at')->nullable();
            $table->unique(['team_id', 'operation_key'], 'twe_operation_unique');
        });
    }

    public function down(): void
    {
        if (DB::table('team_wallet_entries')->exists() || DB::table('team_wallet_reservations')->exists()
            || DB::table('team_wallets')->where(fn ($q) => $q->where('available', '!=', 0)->orWhere('reserved', '!=', 0))->exists()) {
            throw new \RuntimeException('Financial history must be preserved before rollback.');
        }
        Schema::dropIfExists('team_wallet_entries');
        Schema::dropIfExists('team_wallet_reservations');
        Schema::dropIfExists('team_wallets');
    }
};

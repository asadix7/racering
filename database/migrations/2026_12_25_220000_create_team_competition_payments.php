<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('team_competition_payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('participant_id')->unique();
            $table->foreign('participant_id', 'tcp_participant_fk')->references('id')->on('participants')->restrictOnDelete();
            $table->foreignId('payer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('debit_id')->unique()->constrained('wallet_transactions')->restrictOnDelete();
            $table->foreignId('refund_id')->nullable()->unique()->constrained('wallet_transactions')->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->unsignedTinyInteger('refund_percentage');
            $table->unsignedBigInteger('refunded_amount')->default(0);
            $table->string('status', 16);
            $table->foreignId('settled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('team_competition_payments')->exists()) {
            throw new \RuntimeException('Preserve team competition payment history.');
        }
        Schema::dropIfExists('team_competition_payments');
    }
};

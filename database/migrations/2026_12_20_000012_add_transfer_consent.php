<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_membership_transfers', function (Blueprint $table) {
            $table->foreignId('request_id')->nullable()->constrained('team_membership_requests')->restrictOnDelete();
            $table->index(['status', 'expires_at', 'id'], 'team_transfer_expiry_index');
        });
    }

    public function down(): void
    {
        if (DB::table('team_membership_transfers')->whereNotNull('request_id')->exists()) {
            throw new RuntimeException('Cannot remove transfer consent history.');
        }
        Schema::table('team_membership_transfers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('request_id');
            $table->dropIndex('team_transfer_expiry_index');
        });
    }
};

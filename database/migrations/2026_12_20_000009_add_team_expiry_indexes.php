<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['team_membership_requests', 'team_creation_offers'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->index(['status', 'expires_at', 'id'], 'team_expiry_scan_index');
            });
        }
    }

    public function down(): void
    {
        foreach (['team_membership_requests', 'team_creation_offers'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropIndex('team_expiry_scan_index');
            });
        }
    }
};

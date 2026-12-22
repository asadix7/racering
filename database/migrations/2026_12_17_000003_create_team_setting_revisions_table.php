<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_setting_revisions', function (Blueprint $table) {
            $table->id();
            $table->string('scope', 64)->index();
            // Historical identity, not a cascading relationship.
            $table->unsignedBigInteger('actor_id');
            $table->json('old_values');
            $table->json('new_values');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('team_setting_revisions')->exists()) {
            throw new \RuntimeException('Cannot roll back team settings while revision history exists.');
        }

        Schema::drop('team_setting_revisions');
    }
};

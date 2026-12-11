<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Repair migration: `chats.creator_id` / `chats.receiver_id` (App\Models\Chat, api/ChatController).
 *
 * INFERRED from model/controller usage; no production schema dump was available.
 * Compare with production before relying on these definitions. Guarded, so it does
 * nothing where the schema already exists.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['creator_id', 'receiver_id'] as $column) {
            if (!Schema::hasColumn('chats', $column)) {
                Schema::table('chats', function (Blueprint $table) use ($column) {
                    $table->unsignedBigInteger($column)->nullable()->index();
                });
            }
        }
    }

    public function down(): void
    {
        // intentionally empty: this may not have created anything, so it must not drop anything
    }
};

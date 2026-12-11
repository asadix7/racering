<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Repair migration: the `announcement` table (App\Models\Announcement).
 *
 * INFERRED from model/controller usage; no production schema dump was available.
 * Compare with production before relying on these definitions. Guarded, so it does
 * nothing where the schema already exists.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('announcement')) {
            return;
        }

        Schema::create('announcement', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('competition_id')->nullable()->index(); // null for ticket notices
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // intentionally empty: this may not have created anything, so it must not drop anything
    }
};

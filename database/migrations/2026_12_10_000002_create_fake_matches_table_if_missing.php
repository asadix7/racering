<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Repair migration: the `fake_matches` table (App\Models\FakeMatch, AddMatchCompetitionCommand).
 *
 * INFERRED from model/controller usage; no production schema dump was available.
 * Compare with production before relying on these definitions. Guarded, so it does
 * nothing where the schema already exists.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('fake_matches')) {
            return;
        }

        Schema::create('fake_matches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('competition_id')->index();
            $table->unsignedInteger('step')->default(1);
            $table->string('host_name');
            $table->string('guest_name');
            $table->integer('host_score')->nullable();
            $table->integer('guest_score')->nullable();
            $table->string('winner')->nullable(); // a player name or "tie"
            $table->unsignedTinyInteger('status')->default(1);
            $table->timestamp('end_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // intentionally empty: this may not have created anything, so it must not drop anything
    }
};

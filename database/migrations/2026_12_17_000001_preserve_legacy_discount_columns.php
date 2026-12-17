<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('discount', 'active')) {
            Schema::table('discount', function (Blueprint $table) {
                $table->boolean('active')->default(true);
            });
        }

        if (!Schema::hasColumn('discount', 'quantity_per_user')) {
            Schema::table('discount', function (Blueprint $table) {
                $table->integer('quantity_per_user')->nullable();
            });
        }

        if (!Schema::hasColumn('discount', 'user_id')) {
            Schema::table('discount', function (Blueprint $table) {
                // Existing admin discount creation has no owner input. Do not invent an owner
                // or add an unverified FK; use the full users.id range for imported values.
                $table->unsignedBigInteger('user_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        // Forward-only: these fields may predate this migration or contain imported data.
    }
};

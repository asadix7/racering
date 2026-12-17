<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('fake_matches', 'start_at')) {
            Schema::table('fake_matches', function (Blueprint $table) {
                $table->dateTime('start_at')->nullable();
            });
        }

        if (!Schema::hasColumn('fake_matches', 'is_final')) {
            Schema::table('fake_matches', function (Blueprint $table) {
                $table->boolean('is_final')->default(false);
            });
        }

        if (!Schema::hasColumn('matches', 'start_at_update_count')) {
            Schema::table('matches', function (Blueprint $table) {
                $table->unsignedInteger('start_at_update_count')->default(0);
            });
        }

        // The source allowed incomplete bracket rows. Keep the current wider name
        // and step types, and the fresh-schema step default; never narrow legacy values.
        foreach (Schema::getColumns('fake_matches') as $column) {
            $name = $column['name'];
            if (in_array($name, ['host_name', 'guest_name'], true)
                && $column['type'] === 'varchar(255)' && !$column['nullable']) {
                Schema::table('fake_matches', function (Blueprint $table) use ($name, $column) {
                    $table->string($name, 255)->nullable()->collation($column['collation'])->change();
                });
            }

            if ($name === 'step' && $column['type'] === 'int unsigned' && !$column['nullable']) {
                Schema::table('fake_matches', function (Blueprint $table) {
                    $table->unsignedInteger('step')->nullable()->default(1)->change();
                });
            }
        }

        // This is a separate counter from matches.start_at_update_count.
        // Match the source range without narrowing already wider installations.
        foreach (Schema::getColumns('competitions') as $column) {
            if ($column['name'] === 'start_at_update_count'
                && in_array($column['type'], ['tinyint unsigned', 'tinyint(3) unsigned'], true)) {
                Schema::table('competitions', function (Blueprint $table) {
                    $table->unsignedInteger('start_at_update_count')->default(0)->change();
                });
            }
        }
    }

    public function down(): void
    {
        // Forward-only: dropping counters or making historical fields required loses data.
    }
};

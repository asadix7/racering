<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('team_usernames')) {
            Schema::create('team_usernames', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
                $table->string('username', 30)->unique();
                $table->timestamps();
                $table->index(['team_id', 'id'], 'team_usernames_team_id_id_index');
            });
        } elseif (!Schema::hasIndex('team_usernames', 'team_usernames_username_unique')) {
            Schema::table('team_usernames', function (Blueprint $table): void {
                $table->unique('username');
            });
        }

        if (!Schema::hasColumn('teams', 'username')) {
            Schema::table('teams', function (Blueprint $table): void {
                $table->string('username', 30)->nullable()->after('name');
            });
        }
        if (!Schema::hasIndex('teams', 'teams_username_unique')) {
            Schema::table('teams', function (Blueprint $table): void {
                $table->unique('username');
            });
        }

        DB::table('teams')->orderBy('id')->chunkById(100, function ($teams): void {
            foreach ($teams as $team) {
                $username = $team->username;
                if ($username === null || $username === '') {
                    $username = $this->uniqueUsername();
                    DB::table('teams')->where('id', $team->id)->update(['username' => $username]);
                }

                $registered = DB::table('team_usernames')->where('username', $username)->first(['team_id']);
                if ($registered !== null) {
                    if ((int) $registered->team_id !== (int) $team->id) {
                        throw new RuntimeException('Cannot backfill team usernames: a username belongs to another team.');
                    }

                    continue;
                }

                DB::table('team_usernames')->insert([
                    'team_id' => $team->id,
                    'username' => $username,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        $hasRegistry = Schema::hasTable('team_usernames') && DB::table('team_usernames')->exists();
        $hasCurrent = Schema::hasColumn('teams', 'username') && DB::table('teams')->whereNotNull('username')->exists();

        if ($hasRegistry || $hasCurrent) {
            throw new RuntimeException('Cannot roll back team usernames while records exist.');
        }

        if (Schema::hasColumn('teams', 'username')) {
            $hasUnique = Schema::hasIndex('teams', 'teams_username_unique');
            Schema::table('teams', function (Blueprint $table) use ($hasUnique): void {
                if ($hasUnique) {
                    $table->dropUnique(['username']);
                }
                $table->dropColumn('username');
            });
        }

        if (Schema::hasTable('team_usernames')) {
            Schema::drop('team_usernames');
        }
    }

    private function uniqueUsername(): string
    {
        do {
            $username = 'team-'.Str::lower(Str::random(8));
        } while (
            DB::table('team_usernames')->where('username', $username)->exists()
            || DB::table('teams')->where('username', $username)->exists()
        );

        return $username;
    }
};

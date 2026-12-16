<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InstallationSeederTest extends TestCase
{
    use DatabaseTransactions;

    public function test_installation_seeder_restores_missing_options_and_preserves_existing_data(): void
    {
        DB::table('options')->whereIn('key', [
            'themeOptions', 'googleClientSecret', 'loginWithGoogle', 'RegularTypes',
        ])->delete();

        DB::table('options')->where('key', 'appName')->update(['value' => 'Custom installation']);
        $userCount = DB::table('users')->count();

        $this->seed(DatabaseSeeder::class);

        $theme = json_decode(DB::table('options')->where('key', 'themeOptions')->value('value'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($theme['home']['support']);
        $this->assertDatabaseHas('options', ['key' => 'appName', 'value' => 'Custom installation']);
        $this->assertDatabaseHas('options', ['key' => 'googleClientSecret', 'value' => '']);
        $this->assertDatabaseHas('options', ['key' => 'loginWithGoogle', 'value' => '0']);
        $this->assertDatabaseHas('options', ['key' => 'RegularTypes', 'value' => '[]']);

        $counts = [];
        foreach (['options', 'countries', 'provinces', 'cities'] as $table) {
            $counts[$table] = DB::table($table)->count();
            $this->assertGreaterThan(0, $counts[$table]);
        }

        $this->seed(DatabaseSeeder::class);

        foreach ($counts as $table => $count) {
            $this->assertSame($count, DB::table($table)->count());
        }
        $this->assertDatabaseHas('options', ['key' => 'appName', 'value' => 'Custom installation']);
        $this->assertSame($userCount, DB::table('users')->count());
    }
}

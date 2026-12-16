<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Initialize a new installation without creating demo users or transactions.
     * Safe to rerun: existing options and reference IDs are preserved.
     */
    public function run(): void
    {
        DB::transaction(function () {
            $this->call([
                OptionsSeeder::class,
                CountriesSeeder::class,
                ProvincesSeeder::class,
                CitiesSeeder::class,
            ]);
        });
    }
}

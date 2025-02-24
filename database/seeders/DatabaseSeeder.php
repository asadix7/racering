<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->call([
            CountriesSeeder::class,
            ProvincesSeeder::class,
            CitiesSeeder::class,
            OptionsSeeder::class,
            DemoValuesSeeder::class,
            ChatSeeder::class,
            MediaSeeder::class,
            CompetitionSeeder::class,
            MetaSeeder::class,
            FrozenAssetsSeeder::class,
            PlanSeeder::class,
            CommentsSeeder::class,
            PagesSeeder::class,
            CardSeeder::class,
            IdentitySeeder::class,
        ]);
    }
}

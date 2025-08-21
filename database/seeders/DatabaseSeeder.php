<?php

namespace Database\Seeders;

use App\Models\Cat;
use App\Models\Category;
use App\Models\Movie;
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
        Cat::create([
            'name' => 'ex1'
        ]);
        Cat::create([
            'name' => 'ex2'
        ]);
        Cat::create([
            'name' => 'ex3'
        ]);
        Movie::create([
            'title' => 'm1',
            'score' => 4.63,
        ])->categories()->sync([1,2]);
        Movie::create([
            'title' => 'm2',
            'score' => 3.63,
        ])->categories()->sync([2,3]);

//        $this->call([
//            CountriesSeeder::class,
//            ProvincesSeeder::class,
//            CitiesSeeder::class,
//            OptionsSeeder::class,
//            DemoValuesSeeder::class,
//            ChatSeeder::class,
//            MediaSeeder::class,
//            CompetitionSeeder::class,
//            MetaSeeder::class,
//            FrozenAssetsSeeder::class,
//            PlanSeeder::class,
//            CommentsSeeder::class,
//            PagesSeeder::class,
//            CardSeeder::class,
//            IdentitySeeder::class,
//        ]);
    }
}

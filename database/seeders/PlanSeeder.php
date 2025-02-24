<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $plans = [
            ['name' => 'ماهانه', 'amount' => 35000, 'days' => '30'],
            ['name' => 'سالانه', 'amount' => 25000, 'days' => '365'],
        ];
        DB::table('plans')->insert($plans);
    }
}

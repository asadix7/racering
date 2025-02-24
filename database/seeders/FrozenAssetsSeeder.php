<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FrozenAssetsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $frozenAssets = [
            ['user_id' => 3, 'competition_id' => 1001, 'amount' => '30000', 'type' => 'as_award'],
            ['user_id' => 1, 'competition_id' => 1000, 'amount' => '10000', 'type' => 'as_award'],
            ['user_id' => 2, 'competition_id' => 1000, 'amount' => '10000', 'type' => 'as_enter'],
            ['user_id' => 3, 'competition_id' => 1003, 'amount' => '10000', 'type' => 'as_enter'],
        ];
        DB::table('frozen_assets')->insert($frozenAssets);
    }
}

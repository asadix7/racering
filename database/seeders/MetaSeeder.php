<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MetaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $meta = [
            ['metable_type' => 'User', 'metable_id' => 1, 'key' => 'blueTick', 'value' => null],
            ['metable_type' => 'User', 'metable_id' => 1, 'key' => 'Game_Rank_1', 'value' => '21'],
            ['metable_type' => 'User', 'metable_id' => 1, 'key' => 'Game_Rank_2', 'value' => '65'],
            ['metable_type' => 'User', 'metable_id' => 1, 'key' => 'Game_Rank_3', 'value' => '32'],
            ['metable_type' => 'User', 'metable_id' => 1, 'key' => 'Game_Rank_4', 'value' => '54'],
            ['metable_type' => 'User', 'metable_id' => 2, 'key' => 'Game_Rank_1', 'value' => '21'],
            ['metable_type' => 'User', 'metable_id' => 2, 'key' => 'Game_Rank_2', 'value' => '65'],
            ['metable_type' => 'User', 'metable_id' => 2, 'key' => 'Game_Rank_3', 'value' => '32'],
            ['metable_type' => 'User', 'metable_id' => 2, 'key' => 'Game_Rank_4', 'value' => '54'],
            ['metable_type' => 'User', 'metable_id' => 3, 'key' => 'Game_Rank_1', 'value' => '21'],
            ['metable_type' => 'User', 'metable_id' => 3, 'key' => 'Game_Rank_2', 'value' => '65'],
            ['metable_type' => 'User', 'metable_id' => 3, 'key' => 'Game_Rank_3', 'value' => '32'],
            ['metable_type' => 'User', 'metable_id' => 3, 'key' => 'Game_Rank_4', 'value' => '54'],
            ['metable_type' => 'User', 'metable_id' => 4, 'key' => 'Game_Rank_1', 'value' => '21'],
            ['metable_type' => 'User', 'metable_id' => 4, 'key' => 'Game_Rank_2', 'value' => '65'],
            ['metable_type' => 'User', 'metable_id' => 4, 'key' => 'Game_Rank_3', 'value' => '32'],
            ['metable_type' => 'User', 'metable_id' => 4, 'key' => 'Game_Rank_4', 'value' => '54'],
            ['metable_type' => 'User', 'metable_id' => 1, 'key' => 'Awarded', 'value' => '1'], // Match ID
            ['metable_type' => 'User', 'metable_id' => 1, 'key' => 'Awarded', 'value' => '2'],
            ['metable_type' => 'User', 'metable_id' => 1, 'key' => 'Awarded', 'value' => '3'],
            ['metable_type' => 'User', 'metable_id' => 1, 'key' => 'identified', 'value' => '1'],
            // Coupons
            [
                'metable_type' => 'Competitions',
                'metable_id'   => 1000,
                'key'          => 'Coupon_bypercent',
                'value'        => json_encode([
                    'type'        => 'percent',
                    'discount'    => '25',
                    'usedCount'   => 0,
                    'usableCount' => 20,
                    'maxDiscount' => 2000,
                    'expire'      => time() + 3000,
                ]),
            ],
            [
                'metable_type' => 'Competitions',
                'metable_id'   => 1000,
                'key'          => 'Coupon_byprice',
                'value'        => json_encode([
                    'type'        => 'price',
                    'discount'    => '2000',
                    'usedCount'   => 0,
                    'usableCount' => 20,
                    'expire'      => time() + 3000,
                ]),
            ],
            // Prizes
            [
                'metable_type' => 'Competitions',
                'metable_id'   => 1000,
                'key'          => 'Prizes',
                'value'        => json_encode([
                    [
                        'name'   => 'جایزه نفر اول',
                        'amount' => 50000,
                    ],
                    [
                        'name'   => 'جایزه نفر دوم',
                        'amount' => 30000,
                    ],
                    [
                        'name'   => 'جایزه نفر سوم',
                        'amount' => 20000,
                    ],
                ]),
            ],
            // Retry Chances
            [
                'metable_type' => 'Competitions',
                'metable_id'   => 1000,
                'key'          => 'retryChances',
                'value'        => json_encode([
                    1 => '4000',
                    2 => '5000',
                    3 => '7000',
                ]),
            ],
        ];
        DB::table('meta')->insert($meta);
    }
}

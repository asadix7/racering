<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CardSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $cards = [
            [
                'id'             => '1',
                'user_id'        => '1',
                'name'           => 'بانک ملی',
                'iban'           => 'IR86010000000000123456789',
                'account_number' => '123456789',
                'created_at'     => '2020-06-11 00:00:00',
                'updated_at'     => '2020-06-11 00:00:00',
            ],
            [
                'id'             => '2',
                'user_id'        => '1',
                'name'           => 'بانک ملت',
                'iban'           => 'IR2434555464564574757457',
                'account_number' => '123456769',
                'created_at'     => '2020-06-12 00:00:00',
                'updated_at'     => '2020-06-12 00:00:00',
            ],
        ];

        DB::table('cards')->insert($cards);
    }
}

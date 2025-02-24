<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class IdentitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $documents = [
            [
                'id'      => '1',
                'user_id' => '1',
                'key'     => 'nationalCard',
                'value'   => json_encode([
                    'original' => '/uploads/docs/1/identify.jpg',
                    'thumb'    => '/uploads/docs/1/identify-sm.jpg',
                ]),
            ],
            [
                'id'      => '2',
                'user_id' => '1',
                'key'     => 'nationalCard',
                'value'   => json_encode([
                    'original' => '/uploads/docs/1/identify.jpg',
                    'thumb'    => '/uploads/docs/1/identify-sm.jpg',
                ]),
            ],
        ];

        DB::table('identity')->insert($documents);
    }
}

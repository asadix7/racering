<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProvincesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $states = [
            0 => [
                    'id'         => 1,
                    'name'       => 'آذربایجان شرقی',
                    'slug'       => 'آذربایجان-شرقی',
                    'country_id' => 1,
                ],
            1 => [
                    'id'         => 2,
                    'name'       => 'آذربایجان غربی',
                    'slug'       => 'آذربایجان-غربی',
                    'country_id' => 1,
                ],
            2 => [
                    'id'         => 3,
                    'name'       => 'اردبیل',
                    'slug'       => 'اردبیل',
                    'country_id' => 1,
                ],
            3 => [
                    'id'         => 4,
                    'name'       => 'اصفهان',
                    'slug'       => 'اصفهان',
                    'country_id' => 1,
                ],
            4 => [
                    'id'         => 5,
                    'name'       => 'البرز',
                    'slug'       => 'البرز',
                    'country_id' => 1,
                ],
            5 => [
                    'id'         => 6,
                    'name'       => 'ایلام',
                    'slug'       => 'ایلام',
                    'country_id' => 1,
                ],
            6 => [
                    'id'         => 7,
                    'name'       => 'بوشهر',
                    'slug'       => 'بوشهر',
                    'country_id' => 1,
                ],
            7 => [
                    'id'         => 8,
                    'name'       => 'تهران',
                    'slug'       => 'تهران',
                    'country_id' => 1,
                ],
            8 => [
                    'id'         => 9,
                    'name'       => 'چهارمحال و بختیاری',
                    'slug'       => 'چهارمحال-بختیاری',
                    'country_id' => 1,
                ],
            9 => [
                    'id'         => 10,
                    'name'       => 'خراسان جنوبی',
                    'slug'       => 'خراسان-جنوبی',
                    'country_id' => 1,
                ],
            10 => [
                    'id'         => 11,
                    'name'       => 'خراسان رضوی',
                    'slug'       => 'خراسان-رضوی',
                    'country_id' => 1,
                ],
            11 => [
                    'id'         => 12,
                    'name'       => 'خراسان شمالی',
                    'slug'       => 'خراسان-شمالی',
                    'country_id' => 1,
                ],
            12 => [
                    'id'         => 13,
                    'name'       => 'خوزستان',
                    'slug'       => 'خوزستان',
                    'country_id' => 1,
                ],
            13 => [
                    'id'         => 14,
                    'name'       => 'زنجان',
                    'slug'       => 'زنجان',
                    'country_id' => 1,
                ],
            14 => [
                    'id'         => 15,
                    'name'       => 'سمنان',
                    'slug'       => 'سمنان',
                    'country_id' => 1,
                ],
            15 => [
                    'id'         => 16,
                    'name'       => 'سیستان و بلوچستان',
                    'slug'       => 'سیستان-بلوچستان',
                    'country_id' => 1,
                ],
            16 => [
                    'id'         => 17,
                    'name'       => 'فارس',
                    'slug'       => 'فارس',
                    'country_id' => 1,
                ],
            17 => [
                    'id'         => 18,
                    'name'       => 'قزوین',
                    'slug'       => 'قزوین',
                    'country_id' => 1,
                ],
            18 => [
                    'id'         => 19,
                    'name'       => 'قم',
                    'slug'       => 'قم',
                    'country_id' => 1,
                ],
            19 => [
                    'id'         => 20,
                    'name'       => 'کردستان',
                    'slug'       => 'کردستان',
                    'country_id' => 1,
                ],
            20 => [
                    'id'         => 21,
                    'name'       => 'کرمان',
                    'slug'       => 'کرمان',
                    'country_id' => 1,
                ],
            21 => [
                    'id'         => 22,
                    'name'       => 'کرمانشاه',
                    'slug'       => 'کرمانشاه',
                    'country_id' => 1,
                ],
            22 => [
                    'id'         => 23,
                    'name'       => 'کهگیلویه و بویراحمد',
                    'slug'       => 'کهگیلویه-بویراحمد',
                    'country_id' => 1,
                ],
            23 => [
                    'id'         => 24,
                    'name'       => 'گلستان',
                    'slug'       => 'گلستان',
                    'country_id' => 1,
                ],
            24 => [
                    'id'         => 25,
                    'name'       => 'لرستان',
                    'slug'       => 'لرستان',
                    'country_id' => 1,
                ],
            25 => [
                    'id'         => 26,
                    'name'       => 'گیلان',
                    'slug'       => 'گیلان',
                    'country_id' => 1,
                ],
            26 => [
                    'id'         => 27,
                    'name'       => 'مازندران',
                    'slug'       => 'مازندران',
                    'country_id' => 1,
                ],
            27 => [
                    'id'         => 28,
                    'name'       => 'مرکزی',
                    'slug'       => 'مرکزی',
                    'country_id' => 1,
                ],
            28 => [
                    'id'         => 29,
                    'name'       => 'هرمزگان',
                    'slug'       => 'هرمزگان',
                    'country_id' => 1,
                ],
            29 => [
                    'id'         => 30,
                    'name'       => 'همدان',
                    'slug'       => 'همدان',
                    'country_id' => 1,
                ],
            30 => [
                    'id'         => 31,
                    'name'       => 'یزد',
                    'slug'       => 'یزد',
                    'country_id' => 1,
                ],
        ];
        $existing = array_flip(DB::table('provinces')->pluck('id')->all());
        $missing = array_filter($states, fn (array $row) => !isset($existing[$row['id']]));
        foreach (array_chunk($missing, 200) as $chunk) {
            DB::table('provinces')->insert($chunk);
        }
    }
}

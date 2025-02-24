<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CommentsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $comments = [
            ['user_id'             => '1',
                'parent_id'        => null,
                'title'            => 'کامنت اول',
                'content'          => 'لورم ایپسوم :)',
                'publish'          => '1',
                'commentable_type' => 'BlogPost',
                'commentable_id'   => 1,
            ],
            ['user_id'             => '2',
                'parent_id'        => null,
                'title'            => 'کامنت دوم',
                'content'          => 'پاسخ کامنت اول',
                'publish'          => '1',
                'commentable_type' => 'BlogPost',
                'commentable_id'   => 1,
            ],
        ];

        DB::table('comments')->insert($comments);
    }
}

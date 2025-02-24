<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoValuesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     * @throws \Exception
     */
    public function run()
    {
        //دیتا های پیشفرض

        //کاربران
        $users = [
            ['id'                   => 1,
                'phone'             => '09122132354',
                'email'             => 'atorit@gmail.com',
                'username'          => 'atorit',
                'displayName'       => 'atorit',
                'fname'             => 'atorit',
                'lname'             => '',
                'phone_verified_at' => date('Y-m-d H:i:s'),
                'email_verified_at' => date('Y-m-d H:i:s'),
                'password'          => Hash::make('atorit'),
                'type'              => 1,
                'status'            => 'بازی تمام دنیامون شده و ازش لذت میبریم فقط کانتر ، نامبر وان هستم ...',
                'socials'           => json_encode([
                    ['on' => 'instagram', 'username' => 'atorit'],
                    ['on' => 'telegram', 'username' => 'atorit'],
                    ['on' => 'twitch', 'username' => 'atorit'],
                    ['on' => 'steam', 'username' => 'atorit'],
                ]),
                'wallet'      => 100000,
                'country_id'  => 1,
                'province_id' => 1,
                'city_id'     => 1,
                'created_at'  => date('Y-m-d H:i:s', (time() - 2592000)),
            ],
            ['id'                   => 2,
                'phone'             => '09126584934',
                'email'             => 'alirezaei@gmail.com',
                'username'          => 'alirezaei',
                'displayName'       => 'علیرضایی',
                'fname'             => 'محمد',
                'lname'             => 'علیرضایی',
                'phone_verified_at' => date('Y-m-d H:i:s'),
                'email_verified_at' => date('Y-m-d H:i:s'),
                'password'          => Hash::make('12345678'),
                'type'              => 2,
                'status'            => 'بازی تمام دنیامون شده و ازش لذت میبریم فقط کانتر ، نامبر وان هستم ...',
                'socials'           => json_encode([
                    ['on' => 'instagram', 'username' => 'Alirezaei'],
                    ['on' => 'telegram', 'username' => 'Mohammad'],
                    ['on' => 'twitch', 'username' => 'Alirezaei'],
                ]),
                'wallet'      => 1000,
                'country_id'  => 1,
                'province_id' => 2,
                'city_id'     => 82,
                'created_at'  => date('Y-m-d H:i:s', (time() - 2592000)),
                ],
            ['id'                   => 3,
                'phone'             => '09131547695',
                'email'             => 'mohammadi123@gmail.com',
                'username'          => 'mohammadi',
                'displayName'       => 'محمدی',
                'fname'             => 'علی',
                'lname'             => 'محمدی',
                'phone_verified_at' => date('Y-m-d H:i:s'),
                'email_verified_at' => date('Y-m-d H:i:s'),
                'password'          => Hash::make('12345678'),
                'type'              => 2,
                'status'            => 'بازی تمام دنیامون شده و ازش لذت میبریم فقط کانتر ، نامبر وان هستم ...',
                'socials'           => json_encode([
                    ['on' => 'instagram', 'username' => 'Ali'],
                    ['on' => 'telegram', 'username' => 'Mohammadi'],
                    ['on' => 'twitch', 'username' => 'Mohammadi'],
                ]),
                'wallet'      => 0,
                'country_id'  => 1,
                'province_id' => 3,
                'city_id'     => 104,
                'created_at'  => date('Y-m-d H:i:s', (time() - 2592000)),
                ],
            ['id'                   => 4,
                'phone'             => '09388467587',
                'email'             => 'samira@gmail.com',
                'username'          => 'samira',
                'displayName'       => 'سمیرا علیزاده',
                'fname'             => 'سمیرا',
                'lname'             => 'علیزاده',
                'phone_verified_at' => date('Y-m-d H:i:s'),
                'email_verified_at' => date('Y-m-d H:i:s'),
                'password'          => Hash::make('12345678'),
                'type'              => 2,
                'status'            => 'بازی تمام دنیامون شده و ازش لذت میبریم فقط کانتر ، نامبر وان هستم ...',
                'socials'           => json_encode([
                    ['on' => 'instagram', 'username' => 'SamiraAlizade'],
                    ['on' => 'telegram', 'username' => 'Samira'],
                    ['on' => 'twitch', 'username' => 'Alizadeh'],
                ]),
                'wallet'      => 0,
                'country_id'  => 1,
                'province_id' => 4,
                'city_id'     => 125,
                'created_at'  => date('Y-m-d H:i:s', (time() - 2592000)),
                ],
            ['id'                   => 5,
                'phone'             => '09371982712',
                'email'             => 'amirreza@gmail.com',
                'username'          => 'amirreza',
                'displayName'       => 'امیررضا',
                'fname'             => 'امیررضا',
                'lname'             => 'یزدانی',
                'phone_verified_at' => date('Y-m-d H:i:s'),
                'email_verified_at' => date('Y-m-d H:i:s'),
                'password'          => Hash::make('12345678'),
                'type'              => 2,
                'status'            => 'بازی تمام دنیامون شده و ازش لذت میبریم فقط کانتر ، نامبر وان هستم ...',
                'socials'           => json_encode([
                    ['on' => 'instagram', 'username' => 'AmirYazdani'],
                    ['on' => 'telegram', 'username' => 'AmirYazdani'],
                    ['on' => 'twitch', 'username' => 'Yazdani'],
                    ]),
                'wallet'      => 0,
                'country_id'  => 1,
                'province_id' => 5,
                'city_id'     => 225,
                'created_at'  => date('Y-m-d H:i:s', (time() - 2592000)),
                ],
        ];
        DB::table('users')->insert($users);

        //بازی ها
        $games = [
            [
                'name'         => 'Call of Duty Warzone',
                'faName'       => 'وارزون',
                'slug'         => 'warzone',
                'user_id'      => 1,
                'gamePictures' => json_encode([
                    [
                        'options'  => ['originalName' => 'Default.jpg', 'size' => 100000],
                        'original' => 'games/photos/1.jpg',
                        'thumb'    => 'games/photos/1.jpg',
                        'dropzone' => 'games/photos/1.jpg',
                        'modal'    => 'games/photos/1.jpg',
                    ],
                    [
                        'options'  => ['originalName' => 'Default.jpg', 'size' => 100000],
                        'original' => 'games/photos/2.jpg',
                        'thumb'    => 'games/photos/2.jpg',
                        'dropzone' => 'games/photos/2.jpg',
                        'modal'    => 'games/photos/2.jpg',
                    ],
                ]),
                'publish'     => 1,
                'content'     => '<h1>بازی پیشفرض</h1>',
                'excerpt'     => 'متن توضیحات کوتاه',
                'rankingData' => json_encode(['win' => 1, 'lose' => 1, 'draw' => 1]),
                'created_at'  => date('Y-m-d H:i:s', time() - random_int(1, 2340000)),
                'updated_at'  => date('Y-m-d H:i:s', time())],
            [
                'name'         => 'Fortnite',
                'faName'       => 'فورتنایت',
                'slug'         => 'fortnite',
                'user_id'      => 1,
                'gamePictures' => json_encode([
                    [
                        'options'  => ['originalName' => 'Default.jpg', 'size' => 100000],
                        'original' => 'games/photos/3.jpg',
                        'thumb'    => 'games/photos/3.jpg',
                        'dropzone' => 'games/photos/3.jpg',
                        'modal'    => 'games/photos/3.jpg',
                    ],
                    [
                        'options'  => ['originalName' => 'Default.jpg', 'size' => 100000],
                        'original' => 'games/photos/4.jpg',
                        'thumb'    => 'games/photos/4.jpg',
                        'dropzone' => 'games/photos/4.jpg',
                        'modal'    => 'games/photos/4.jpg',
                    ],
                ]),
                'publish'     => 1,
                'content'     => '<h1>بازی پیشفرض</h1>',
                'excerpt'     => 'متن توضیحات کوتاه',
                'rankingData' => json_encode(['win' => 1, 'lose' => 1, 'draw' => 1]),
                'created_at'  => date('Y-m-d H:i:s', (time() - random_int(1, 2340000))),
                'updated_at'  => date('Y-m-d H:i:s', time())],
            [
                'name'         => 'CSGO',
                'faName'       => 'سی اس گو',
                'slug'         => 'csgo',
                'user_id'      => 1,
                'gamePictures' => json_encode([
                    [
                        'options'  => ['originalName' => 'Default.jpg', 'size' => 100000],
                        'original' => 'games/photos/5.jpg',
                        'thumb'    => 'games/photos/5.jpg',
                        'dropzone' => 'games/photos/5.jpg',
                        'modal'    => 'games/photos/5.jpg',
                    ],
                ]),
                'publish'     => 1,
                'content'     => '<h1>بازی پیشفرض</h1>',
                'excerpt'     => 'متن توضیحات کوتاه',
                'rankingData' => json_encode(['win' => 1, 'lose' => 1, 'draw' => 1]),
                'created_at'  => date('Y-m-d H:i:s', (time() - random_int(1, 2340000))),
                'updated_at'  => date('Y-m-d H:i:s', time())],
            [
                'name'         => 'Dota 2',
                'faName'       => 'دوتا 2',
                'slug'         => 'dota2',
                'user_id'      => 1,
                'gamePictures' => json_encode([
                    [
                        'options'  => ['originalName' => 'Default.jpg', 'size' => 100000],
                        'original' => 'games/photos/6.jpg',
                        'thumb'    => 'games/photos/6.jpg',
                        'dropzone' => 'games/photos/6.jpg',
                        'modal'    => 'games/photos/6.jpg',
                    ],
                ]),
                'publish'     => 1,
                'content'     => '<h1>بازی پیشفرض</h1>',
                'excerpt'     => 'متن توضیحات کوتاه',
                'rankingData' => json_encode(['win' => 1, 'lose' => 1, 'draw' => 1]),
                'created_at'  => date('Y-m-d H:i:s', (time() - random_int(1, 2340000))),
                'updated_at'  => date('Y-m-d H:i:s', time())],
            ];
        DB::table('games')->insert($games);

        //ایونت ها
        $events = [
            [
                'user_id'      => 3,
                'title'        => 'ایونت پیشفرض',
                'eventPicture' => json_encode([
                    [
                        'options'  => ['originalName' => 'Default.jpg', 'size' => 100000],
                        'original' => 'events/photos/event.jpg',
                        'thumb'    => 'events/photos/event.jpg',
                        'dropzone' => 'events/photos/event.jpg',
                        'modal'    => 'events/photos/event.jpg',
                    ],
                ]),
                'content'    => '<h1>ایونت پیشفرض</h1>',
                'excerpt'    => 'متن توضیحات کوتاه',
                'slug'       => 'default',
                'created_at' => date('Y-m-d H:i:s', (time() - random_int(1, 2340000))),
                'updated_at' => date('Y-m-d H:i:s', time()),
            ],
            [
                'user_id'      => 3,
                'title'        => 'ایونت المپیک',
                'eventPicture' => json_encode([
                    [
                        'options'  => ['originalName' => 'Default.jpg', 'size' => 100000],
                        'original' => 'events/photos/olympic-flag.jpg',
                        'thumb'    => 'events/photos/olympic-flag.jpg',
                        'dropzone' => 'events/photos/olympic-flag.jpg',
                        'modal'    => 'events/photos/olympic-flag.jpg',
                    ],
                ]),
                'content'    => '<h1>ایونت پیشفرض</h1>',
                'excerpt'    => 'متن توضیحات کوتاه',
                'slug'       => 'olympic',
                'created_at' => date('Y-m-d H:i:s', (time() - random_int(1, 2340000))),
                'updated_at' => date('Y-m-d H:i:s', time()),
            ],
        ];
        DB::table('events')->insert($events);

        // سفارشات و شرکت کننده ها
        $orders = [
            ['payment_id' => md5(uniqid()), 'user_id' => 2, 'payed_for' => 'Competitions', 'payed_for_id' => 1, 'payed' => 10000, 'status' => 0, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')],
            ['payment_id' => md5(uniqid()), 'user_id' => 1, 'payed_for' => 'Competitions', 'payed_for_id' => 2, 'payed' => 50000, 'status' => 0, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')],
            ['payment_id' => md5(uniqid()), 'user_id' => 2, 'payed_for' => 'Competitions', 'payed_for_id' => 3, 'payed' => 60000, 'status' => 0, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')],
            ['payment_id' => md5(uniqid()), 'user_id' => 1, 'payed_for' => 'Competitions', 'payed_for_id' => 4, 'payed' => 10800, 'status' => 0, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')],
            ['payment_id' => md5(uniqid()), 'user_id' => 3, 'payed_for' => 'Competitions', 'payed_for_id' => 3, 'payed' => 60000, 'status' => 0, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')],
            ['payment_id' => md5(uniqid()), 'user_id' => 4, 'payed_for' => 'Competitions', 'payed_for_id' => 2, 'payed' => 10000, 'status' => 0, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')],
            ['payment_id' => md5(uniqid()), 'user_id' => 4, 'payed_for' => 'Competitions', 'payed_for_id' => 1, 'payed' => 10000, 'status' => 0, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')],
            ['payment_id' => md5(uniqid()), 'user_id' => 1, 'payed_for' => 'Competitions', 'payed_for_id' => 3, 'payed' => 90000, 'status' => 0, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')],
        ];
        DB::table('orders')->insert($orders);

        // شرکت کننده ها
        /*
        $participants = array(
            [
                'competition_id' => 1000,
                'participant_type' => 'User',
                'participant_id' => 2,
            ],
            [
                'competition_id' => 1000,
                'participant_type' => 'User',
                'participant_id' => 1,
            ],
            [
                'competition_id' => 1002,
                'participant_type' => 'Unregistered',
                'participant_id' => 1,
            ],
            [
                'competition_id' => 1003,
                'participant_type' => 'Unregistered',
                'participant_id' => 2,
            ],
        );
        DB::table('participants')->insert($participants);
*/
        $unregistered = [
            [
                'name'  => 'محمدرضا',
                'email' => 'mohammadreza@gmail.com',
            ],
            [
                'name'  => 'احمدرضا',
                'email' => 'ahmadreza@gmail.com',
            ],
        ];
        DB::table('unregistered_users')->insert($unregistered);

        $orderables = [
            ['order_id' => 1, 'orderable_id' => 1, 'orderable_type' => 'Competitions'],
            ['order_id' => 2, 'orderable_id' => 2, 'orderable_type' => 'Competitions'],
            ['order_id' => 3, 'orderable_id' => 3, 'orderable_type' => 'Competitions'],
            ['order_id' => 4, 'orderable_id' => 4, 'orderable_type' => 'Competitions'],
            ['order_id' => 5, 'orderable_id' => 3, 'orderable_type' => 'Competitions'],
            ['order_id' => 6, 'orderable_id' => 2, 'orderable_type' => 'Competitions'],
            ['order_id' => 7, 'orderable_id' => 1, 'orderable_type' => 'Competitions'],
            ['order_id' => 8, 'orderable_id' => 3, 'orderable_type' => 'Competitions'],
        ];
        DB::table('orderables')->insert($orderables);

        $values = [
            ['month' => verta(date('Y-m-d H:i:s', time() - (2592000 * 3)))->format('%B'), 'value' => '0'],
            ['month' => verta(date('Y-m-d H:i:s', time() - (2592000 * 2)))->format('%B'), 'value' => '0'],
            ['month' => verta(date('Y-m-d H:i:s', time() - 2592000))->format('%B'), 'value' => '0'],
        ];
        $chart = [
            ['chart_id' => 1, 'key' => 'capacity', 'value' => json_encode($values)],
            ['chart_id' => 1, 'key' => 'dataset', 'value' => json_encode($values)],
        ];
        DB::table('chart_data')->insert($chart);

        // Matches
        /*
        $matches = array(
            ['competition_id'=>1000,'step'=>1,'host_id'=>1,'host_type'=>'User','host_score'=>3,'guest_id'=>2,'guest_type'=>'User','guest_score'=>1,'winner'=>'host'],
            ['competition_id'=>1000,'step'=>2,'host_id'=>2,'host_type'=>'User','host_score'=>1,'guest_id'=>1,'guest_type'=>'User','guest_score'=>3,'winner'=>'guest'],
            ['competition_id'=>1000,'step'=>3,'host_id'=>1,'host_type'=>'User','host_score'=>3,'guest_id'=>4,'guest_type'=>'User','guest_score'=>0,'winner'=>'host']
        );
        DB::table('matches')->insert($matches);
        */

        $likeables = [
            ['id' => 1, 'user_id' => 1, 'action' => 'like', 'likeable_type' => 'User', 'likeable_id' => 2],
            ['id' => 2, 'user_id' => 1, 'action' => 'like', 'likeable_type' => 'User', 'likeable_id' => 3],
            ['id' => 3, 'user_id' => 1, 'action' => 'like', 'likeable_type' => 'User', 'likeable_id' => 4],
            ['id' => 4, 'user_id' => 2, 'action' => 'like', 'likeable_type' => 'User', 'likeable_id' => 1],
            ['id' => 5, 'user_id' => 2, 'action' => 'like', 'likeable_type' => 'User', 'likeable_id' => 3],
            ['id' => 6, 'user_id' => 4, 'action' => 'like', 'likeable_type' => 'User', 'likeable_id' => 3],
            ['id' => 7, 'user_id' => 3, 'action' => 'like', 'likeable_type' => 'User', 'likeable_id' => 2],
            ['id' => 8, 'user_id' => 1, 'action' => 'like', 'likeable_type' => 'Competitions', 'likeable_id' => 1],
            ['id' => 9, 'user_id' => 1, 'action' => 'like', 'likeable_type' => 'Competitions', 'likeable_id' => 4],
        ];
        DB::table('likeables')->insert($likeables);

        $lists = [
            ['name' => 'منوی اصلی', 'menu_id' => 'main-menu', 'parent_id' => null, 'url' => null, 'user_id' => 1],
            ['name' => 'راهنمای کاربران', 'menu_id' => null, 'parent_id' => 1, 'url' => '/faq', 'user_id' => 1],
            ['name' => 'تعرفه ها', 'menu_id' => null, 'parent_id' => 1, 'url' => '/pricing', 'user_id' => 1],
            ['name' => 'مستندات', 'menu_id' => null, 'parent_id' => 1, 'url' => '/documentation', 'user_id' => 1],
            ['name' => 'درباره ما', 'menu_id' => null, 'parent_id' => 1, 'url' => '/about-us', 'user_id' => 1],
            ['name' => 'اسپانسر ها', 'menu_id' => null, 'parent_id' => 1, 'url' => '/sponsors', 'user_id' => 1],

            ['name' => 'دسترسی سریع', 'menu_id' => 'quick-access', 'parent_id' => null, 'url' => null, 'user_id' => 1],
            ['name' => 'مشاهده مسابقات', 'menu_id' => null, 'parent_id' => 7, 'url' => '/tournaments', 'user_id' => 1],
            ['name' => 'مشاهده ایونت ها', 'menu_id' => null, 'parent_id' => 7, 'url' => '/events', 'user_id' => 1],
            ['name' => 'مجریان مسابقه', 'menu_id' => null, 'parent_id' => 7, 'url' => '#', 'user_id' => 1],
            ['name' => 'قیمت گذاری ها', 'menu_id' => null, 'parent_id' => 7, 'url' => '/pricing', 'user_id' => 1],
            ['name' => 'قوانین و شرایط', 'menu_id' => null, 'parent_id' => 7, 'url' => '/rules', 'user_id' => 1],

            ['name' => 'بخش های کاربری', 'menu_id' => 'user-access', 'parent_id' => null, 'url' => null, 'user_id' => 1],
            ['name' => 'مشاهده مسابقات', 'menu_id' => null, 'parent_id' => 13, 'url' => '/tournaments', 'user_id' => 1],
            ['name' => 'مشاهده ایونت ها', 'menu_id' => null, 'parent_id' => 13, 'url' => '/events', 'user_id' => 1],
            ['name' => 'مجریان مسابقه', 'menu_id' => null, 'parent_id' => 13, 'url' => '#', 'user_id' => 1],
            ['name' => 'قیمت گذاری ها', 'menu_id' => null, 'parent_id' => 13, 'url' => '/pricing', 'user_id' => 1],
            ['name' => 'قوانین و شرایط', 'menu_id' => null, 'parent_id' => 13, 'url' => '/rules', 'user_id' => 1],
        ];

        DB::table('lists')->insert($lists);

        $categories = [
            ['id' => 1, 'name' => 'استراتژیک', 'slug' => 'strategic', 'type' => 'Game', 'parent_id' => null, 'description' => null],
            ['id' => 2, 'name' => 'اکشن', 'slug' => 'action', 'type' => 'Game', 'parent_id' => null, 'description' => 'بازی اکشن (به انگلیسی: Action Game) به سبکی در بازی ویدئویی اطلاق می‌شود که روش اصلی پیشروی در بازی از طریق فعالیت‌های فیزیکی شخصیت بازی باشد و بیشتر بر پایه زد و خورد با سلاح‌های سرد و گرم یا مشت و لگد طراحی شده‌اند.'],
            ['id' => 3, 'name' => 'بتل رویال', 'slug' => 'battle-royale', 'type' => 'Game', 'parent_id' => 2, 'description' => null],
            ['id' => 4, 'name' => 'اولین زیردسته', 'slug' => 'first', 'type' => 'Game', 'parent_id' => 1, 'description' => null],
            ['id' => 5, 'name' => 'دومین زیردسته', 'slug' => 'second', 'type' => 'Game', 'parent_id' => 4, 'description' => null],
            ['id' => 6, 'name' => 'ماجراجویی', 'slug' => 'adventure', 'type' => 'Game', 'parent_id' => null, 'description' => null],
            ['id' => 7, 'name' => 'پادکست ها', 'slug' => 'podcast', 'type' => 'BlogPost', 'parent_id' => null, 'description' => null],
            ['id' => 8, 'name' => 'بازی ها', 'slug' => 'game', 'type' => 'BlogPost', 'parent_id' => null, 'description' => null],
            ['id' => 9, 'name' => 'اخبار و مقالات', 'slug' => 'news', 'type' => 'BlogPost', 'parent_id' => null, 'description' => null],
            ['id' => 10, 'name' => 'پرسش های مسابقات', 'slug' => 'tournaments', 'type' => 'FAQ', 'parent_id' => null, 'description' => null],
            ['id' => 11, 'name' => 'پرسش های اسپانسرینگ', 'slug' => 'sponsors', 'type' => 'FAQ', 'parent_id' => null, 'description' => null],
            ['id' => 12, 'name' => 'پرسش های ایجاد مسابقه', 'slug' => 'make-tournament', 'type' => 'FAQ', 'parent_id' => null, 'description' => null],
            ['id' => 13, 'name' => 'پرسش های پرداخت', 'slug' => 'payment', 'type' => 'FAQ', 'parent_id' => null, 'description' => null],
            ['id' => 14, 'name' => 'پرسش های پشتیبانی', 'slug' => 'support', 'type' => 'FAQ', 'parent_id' => null, 'description' => null],
            ['id' => 15, 'name' => 'گزارش تخلف', 'slug' => 'report', 'type' => 'Ticket', 'parent_id' => null, 'description' => null],
            ['id' => 16, 'name' => 'پشتیبانی فنی', 'slug' => 'technical', 'type' => 'Ticket', 'parent_id' => null, 'description' => null],
            ['id' => 17, 'name' => 'پشتیبانی مالی', 'slug' => 'financial', 'type' => 'Ticket', 'parent_id' => null, 'description' => null],
        ];

        DB::table('categories')->insert($categories);

        $categorizables = [
            ['categorizable_type' => 'Game', 'categorizable_id' => 1, 'category_id' => 3],
            ['categorizable_type' => 'Game', 'categorizable_id' => 2, 'category_id' => 2],
            ['categorizable_type' => 'Game', 'categorizable_id' => 2, 'category_id' => 3],
            ['categorizable_type' => 'Game', 'categorizable_id' => 3, 'category_id' => 2],
            ['categorizable_type' => 'Game', 'categorizable_id' => 3, 'category_id' => 3],
            ['categorizable_type' => 'Game', 'categorizable_id' => 3, 'category_id' => 5],
            ['categorizable_type' => 'Game', 'categorizable_id' => 4, 'category_id' => 1],
            ['categorizable_type' => 'FAQ', 'categorizable_id' => 1, 'category_id' => 9],
            ['categorizable_type' => 'FAQ', 'categorizable_id' => 1, 'category_id' => 11],
            ['categorizable_type' => 'FAQ', 'categorizable_id' => 2, 'category_id' => 10],
            ['categorizable_type' => 'FAQ', 'categorizable_id' => 3, 'category_id' => 12],
            ['categorizable_type' => 'Ticket', 'categorizable_id' => 1, 'category_id' => 14],
            ['categorizable_type' => 'Ticket', 'categorizable_id' => 2, 'category_id' => 15],
            ['categorizable_type' => 'BlogPost', 'categorizable_id' => 1, 'category_id' => 7],
            ['categorizable_type' => 'BlogPost', 'categorizable_id' => 2, 'category_id' => 7],
            ['categorizable_type' => 'BlogPost', 'categorizable_id' => 3, 'category_id' => 7],
            ['categorizable_type' => 'BlogPost', 'categorizable_id' => 4, 'category_id' => 7],
            ['categorizable_type' => 'BlogPost', 'categorizable_id' => 5, 'category_id' => 8],
            ['categorizable_type' => 'BlogPost', 'categorizable_id' => 6, 'category_id' => 8],
            ['categorizable_type' => 'BlogPost', 'categorizable_id' => 7, 'category_id' => 8],
            ['categorizable_type' => 'BlogPost', 'categorizable_id' => 8, 'category_id' => 8],
            ['categorizable_type' => 'BlogPost', 'categorizable_id' => 1, 'category_id' => 9],
            ['categorizable_type' => 'BlogPost', 'categorizable_id' => 11, 'category_id' => 9],
            ['categorizable_type' => 'BlogPost', 'categorizable_id' => 10, 'category_id' => 9],
            ['categorizable_type' => 'BlogPost', 'categorizable_id' => 9, 'category_id' => 9],
        ];

        DB::table('categorizables')->insert($categorizables);

        $blog_posts = [
            [
                'title'        => 'مسابقات پاییز با حمایت بانک سامان و وب سایت آتوریت شروع شد',
                'slug'         => 'post-1',
                'user_id'      => 1,
                'content'      => '<h3>سلام این اولین پست ماست :)</h3>',
                'excerpt'      => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای ...',
                'publish'      => 1,
                'postPictures' => json_encode([
                    [
                        'options'  => ['originalName' => 'Default.jpg', 'size' => 100000],
                        'original' => 'blog/photos/1.jpg',
                        'thumb'    => 'blog/photos/1.jpg',
                        'dropzone' => 'blog/photos/1.jpg',
                        'modal'    => 'blog/photos/1.jpg',
                        'xs-thumb' => 'blog/photos/1.jpg',
                        'sm-thumb' => 'blog/photos/1.jpg',
                        'md-thumb' => 'blog/photos/1.jpg',
                        'lg-thumb' => 'blog/photos/1.jpg',
                    ],
                ]),
                'created_at' => date('Y-m-d H:i:s', time()),
            ],
            [
                'title'        => 'مسابقات پاییز با حمایت بانک سامان و وب سایت آتوریت شروع شد',
                'slug'         => 'post-2',
                'user_id'      => 1,
                'content'      => '<h3>سلام این اولین پست ماست :)</h3>',
                'excerpt'      => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای ...',
                'publish'      => 1,
                'postPictures' => json_encode([
                    [
                        'options'  => ['originalName' => 'Default.jpg', 'size' => 100000],
                        'original' => 'blog/photos/1.jpg',
                        'thumb'    => 'blog/photos/1.jpg',
                        'dropzone' => 'blog/photos/1.jpg',
                        'modal'    => 'blog/photos/1.jpg',
                        'xs-thumb' => 'blog/photos/1.jpg',
                        'sm-thumb' => 'blog/photos/1.jpg',
                        'md-thumb' => 'blog/photos/1.jpg',
                        'lg-thumb' => 'blog/photos/1.jpg',
                    ],
                ]),
                'created_at' => date('Y-m-d H:i:s', time()),
            ],
            [
                'title'        => 'مسابقات پاییز با حمایت بانک سامان و وب سایت آتوریت شروع شد',
                'slug'         => 'post-3',
                'user_id'      => 1,
                'content'      => '<h3>سلام این اولین پست ماست :)</h3>',
                'excerpt'      => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای ...',
                'publish'      => 1,
                'postPictures' => json_encode([
                    [
                        'options'  => ['originalName' => 'Default.jpg', 'size' => 100000],
                        'original' => 'blog/photos/1.jpg',
                        'thumb'    => 'blog/photos/1.jpg',
                        'dropzone' => 'blog/photos/1.jpg',
                        'modal'    => 'blog/photos/1.jpg',
                        'xs-thumb' => 'blog/photos/1.jpg',
                        'sm-thumb' => 'blog/photos/1.jpg',
                        'md-thumb' => 'blog/photos/1.jpg',
                        'lg-thumb' => 'blog/photos/1.jpg',
                    ],
                ]),
                'created_at' => date('Y-m-d H:i:s', time()),
            ],
            [
                'title'        => 'مسابقات پاییز با حمایت بانک سامان و وب سایت آتوریت شروع شد',
                'slug'         => 'post-4',
                'user_id'      => 1,
                'content'      => '<h3>سلام این اولین پست ماست :)</h3>',
                'excerpt'      => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای ...',
                'publish'      => 1,
                'postPictures' => json_encode([
                    [
                        'options'  => ['originalName' => 'Default.jpg', 'size' => 100000],
                        'original' => 'blog/photos/1.jpg',
                        'thumb'    => 'blog/photos/1.jpg',
                        'dropzone' => 'blog/photos/1.jpg',
                        'modal'    => 'blog/photos/1.jpg',
                        'xs-thumb' => 'blog/photos/1.jpg',
                        'sm-thumb' => 'blog/photos/1.jpg',
                        'md-thumb' => 'blog/photos/1.jpg',
                        'lg-thumb' => 'blog/photos/1.jpg',
                    ],
                ]),
                'created_at' => date('Y-m-d H:i:s', time()),
            ],
            [
                'title'        => 'مسابقات پاییز با حمایت بانک سامان و وب سایت آتوریت شروع شد',
                'slug'         => 'post-5',
                'user_id'      => 1,
                'content'      => '<h3>سلام این اولین پست ماست :)</h3>',
                'excerpt'      => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای ...',
                'publish'      => 1,
                'postPictures' => json_encode([
                    [
                        'options'  => ['originalName' => 'Default.jpg', 'size' => 100000],
                        'original' => 'blog/photos/1.jpg',
                        'thumb'    => 'blog/photos/1.jpg',
                        'dropzone' => 'blog/photos/1.jpg',
                        'modal'    => 'blog/photos/1.jpg',
                        'xs-thumb' => 'blog/photos/1.jpg',
                        'sm-thumb' => 'blog/photos/1.jpg',
                        'md-thumb' => 'blog/photos/1.jpg',
                        'lg-thumb' => 'blog/photos/1.jpg',
                    ],
                ]),
                'created_at' => date('Y-m-d H:i:s', time()),
            ],
            [
                'title'        => 'مسابقات پاییز با حمایت بانک سامان و وب سایت آتوریت شروع شد',
                'slug'         => 'post-6',
                'user_id'      => 1,
                'content'      => '<h3>سلام این اولین پست ماست :)</h3>',
                'excerpt'      => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای ...',
                'publish'      => 1,
                'postPictures' => json_encode([
                    [
                        'options'  => ['originalName' => 'Default.jpg', 'size' => 100000],
                        'original' => 'blog/photos/1.jpg',
                        'thumb'    => 'blog/photos/1.jpg',
                        'dropzone' => 'blog/photos/1.jpg',
                        'modal'    => 'blog/photos/1.jpg',
                        'xs-thumb' => 'blog/photos/1.jpg',
                        'sm-thumb' => 'blog/photos/1.jpg',
                        'md-thumb' => 'blog/photos/1.jpg',
                        'lg-thumb' => 'blog/photos/1.jpg',
                    ],
                ]),
                'created_at' => date('Y-m-d H:i:s', time()),
            ],
            [
                'title'        => 'مسابقات پاییز با حمایت بانک سامان و وب سایت آتوریت شروع شد',
                'slug'         => 'post-7',
                'user_id'      => 1,
                'content'      => '<h3>سلام این اولین پست ماست :)</h3>',
                'excerpt'      => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای ...',
                'publish'      => 1,
                'postPictures' => json_encode([
                    [
                        'options'  => ['originalName' => 'Default.jpg', 'size' => 100000],
                        'original' => 'blog/photos/1.jpg',
                        'thumb'    => 'blog/photos/1.jpg',
                        'dropzone' => 'blog/photos/1.jpg',
                        'modal'    => 'blog/photos/1.jpg',
                        'xs-thumb' => 'blog/photos/1.jpg',
                        'sm-thumb' => 'blog/photos/1.jpg',
                        'md-thumb' => 'blog/photos/1.jpg',
                        'lg-thumb' => 'blog/photos/1.jpg',
                    ],
                ]),
                'created_at' => date('Y-m-d H:i:s', time()),
            ],
            [
                'title'        => 'مسابقات پاییز با حمایت بانک سامان و وب سایت آتوریت شروع شد',
                'slug'         => 'post-8',
                'user_id'      => 1,
                'content'      => '<h3>سلام این اولین پست ماست :)</h3>',
                'excerpt'      => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای ...',
                'publish'      => 1,
                'postPictures' => json_encode([
                    [
                        'options'  => ['originalName' => 'Default.jpg', 'size' => 100000],
                        'original' => 'blog/photos/1.jpg',
                        'thumb'    => 'blog/photos/1.jpg',
                        'dropzone' => 'blog/photos/1.jpg',
                        'modal'    => 'blog/photos/1.jpg',
                        'xs-thumb' => 'blog/photos/1.jpg',
                        'sm-thumb' => 'blog/photos/1.jpg',
                        'md-thumb' => 'blog/photos/1.jpg',
                        'lg-thumb' => 'blog/photos/1.jpg',
                    ],
                ]),
                'created_at' => date('Y-m-d H:i:s', time()),
            ],
            [
                'title'        => 'مسابقات پاییز با حمایت بانک سامان و وب سایت آتوریت شروع شد',
                'slug'         => 'post-9',
                'user_id'      => 1,
                'content'      => '<h3>سلام این اولین پست ماست :)</h3>',
                'excerpt'      => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای ...',
                'publish'      => 1,
                'postPictures' => json_encode([
                    [
                        'options'  => ['originalName' => 'Default.jpg', 'size' => 100000],
                        'original' => 'blog/photos/1.jpg',
                        'thumb'    => 'blog/photos/1.jpg',
                        'dropzone' => 'blog/photos/1.jpg',
                        'modal'    => 'blog/photos/1.jpg',
                        'xs-thumb' => 'blog/photos/1.jpg',
                        'sm-thumb' => 'blog/photos/1.jpg',
                        'md-thumb' => 'blog/photos/1.jpg',
                        'lg-thumb' => 'blog/photos/1.jpg',
                    ],
                ]),
                'created_at' => date('Y-m-d H:i:s', time()),
            ],
            [
                'title'        => 'مسابقات پاییز با حمایت بانک سامان و وب سایت آتوریت شروع شد',
                'slug'         => 'post-10',
                'user_id'      => 1,
                'content'      => '<h3>سلام این اولین پست ماست :)</h3>',
                'excerpt'      => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای ...',
                'publish'      => 1,
                'postPictures' => json_encode([
                    [
                        'options'  => ['originalName' => 'Default.jpg', 'size' => 100000],
                        'original' => 'blog/photos/1.jpg',
                        'thumb'    => 'blog/photos/1.jpg',
                        'dropzone' => 'blog/photos/1.jpg',
                        'modal'    => 'blog/photos/1.jpg',
                        'xs-thumb' => 'blog/photos/1.jpg',
                        'sm-thumb' => 'blog/photos/1.jpg',
                        'md-thumb' => 'blog/photos/1.jpg',
                        'lg-thumb' => 'blog/photos/1.jpg',
                    ],
                ]),
                'created_at' => date('Y-m-d H:i:s', time()),
            ],
            [
                'title'        => 'مسابقات پاییز با حمایت بانک سامان و وب سایت آتوریت شروع شد',
                'slug'         => 'post-11',
                'user_id'      => 1,
                'content'      => '<h3>سلام این اولین پست ماست :)</h3>',
                'excerpt'      => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای ...',
                'publish'      => 1,
                'postPictures' => json_encode([
                    [
                        'options'  => ['originalName' => 'Default.jpg', 'size' => 100000],
                        'original' => 'blog/photos/1.jpg',
                        'thumb'    => 'blog/photos/1.jpg',
                        'dropzone' => 'blog/photos/1.jpg',
                        'modal'    => 'blog/photos/1.jpg',
                        'xs-thumb' => 'blog/photos/1.jpg',
                        'sm-thumb' => 'blog/photos/1.jpg',
                        'md-thumb' => 'blog/photos/1.jpg',
                        'lg-thumb' => 'blog/photos/1.jpg',
                    ],
                ]),
                'created_at' => date('Y-m-d H:i:s', time()),
            ],
        ];
        DB::table('blog_posts')->insert($blog_posts);

        $blog_postables = [
            ['blog_post_id' => 1, 'blog_postable_type' => 'Game', 'blog_postable_id' => 1],
            ['blog_post_id' => 1, 'blog_postable_type' => 'Game', 'blog_postable_id' => 2],
            ['blog_post_id' => 1, 'blog_postable_type' => 'Game', 'blog_postable_id' => 3],
            ['blog_post_id' => 1, 'blog_postable_type' => 'Game', 'blog_postable_id' => 4],
        ];
        DB::table('blog_postables')->insert($blog_postables);

        $faq = [
            [
                'question'     => 'شرایط و مراحل اسپانسرینگ به چه صورت است ؟',
                'slug'         => 'اولین-پاسخ',
                'answer'       => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ، و با استفاده از طراحان گرافیک است، چاپگرها و متون بلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است، و برای شرایط فعلی تکنولوژی مورد نیاز، و کاربردهای متنوع با هدف بهبود ابزارهای کاربردی می باشد، کتابهای زیادی در شصت و سه درصد گذشته حال و آینده، شناخت فراوان جامعه و متخصصان را می طلبد، تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی، و فرهنگ پیشرو در زبان فارسی ایجاد کرد، در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها، و شرایط سخت تایپ به پایان رسد و زمان مورد نیاز شامل حروفچینی دستاوردهای اصلی، و جوابگوی سوالات پیوسته اهل دنیای موجود طراحی اساسا مورد استفاده قرار گیرد.',
                'user_id'      => 2,
                'responder_id' => 1,
                'status'       => 0,
                'important'    => 0,
            ],
            [
                'question'     => 'هر کاربر به صورت رایگان چند مسابقه میتواند ایجاد کند ؟',
                'slug'         => 'دومین-پاسخ',
                'answer'       => '<ol><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع با هدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه و متخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگ پیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایط سخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجود طراحی اساسا مورد استفاده قرار گیرد.</li><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع با هدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه و متخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگ پیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایط سخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجود طراحی اساسا مورد استفاده قرار گیرد.</li><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع با هدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه و متخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگ پیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایط سخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجود طراحی اساسا مورد استفاده قرار گیرد.</li></ol>',
                'user_id'      => 2,
                'responder_id' => 1,
                'status'       => 2,
                'important'    => 1,
            ],
            [
                'question'     => 'آیا هر شرکتی میتواند اسپانسر شود ؟',
                'slug'         => 'سومین-پاسخ',
                'answer'       => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ، و با استفاده از طراحان گرافیک است، چاپگرها و متون بلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است، و برای شرایط فعلی تکنولوژی مورد نیاز، و کاربردهای متنوع با هدف بهبود ابزارهای کاربردی می باشد، کتابهای زیادی در شصت و سه درصد گذشته حال و آینده، شناخت فراوان جامعه و متخصصان را می طلبد، تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی، و فرهنگ پیشرو در زبان فارسی ایجاد کرد، در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها، و شرایط سخت تایپ به پایان رسد و زمان مورد نیاز شامل حروفچینی دستاوردهای اصلی، و جوابگوی سوالات پیوسته اهل دنیای موجود طراحی اساسا مورد استفاده قرار گیرد.',
                'user_id'      => 2,
                'responder_id' => 1,
                'status'       => 1,
                'important'    => 0,
            ],
        ];
        DB::table('faq')->insert($faq);

        $rules = [
            [
                'title'   => 'قوانین عمومی',
                'slug'    => 'قوانین-عمومی',
                'content' => '<ol><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li></ol>',
                'user_id' => 1,
                'status'  => 1,
            ],
            [
                'title'   => 'تعریف مسابقه و شرایط ویژه',
                'slug'    => 'تعریف-مسابقه-و-شرایط-ویژه',
                'content' => '<ol><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li></ol>',
                'user_id' => 1,
                'status'  => 1,
            ],
            [
                'title'   => 'ارتباط و پشتیبانی ها',
                'slug'    => 'ارتباط-و-پشتیبانی-ها',
                'content' => '<ol><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li></ol>',
                'user_id' => 1,
                'status'  => 1,
            ],
            [
                'title'   => 'سیاست‌های رعایت حریم شخصی',
                'slug'    => 'سیاست-های-رعایت-حریم-شخصی',
                'content' => '<ol><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li></ol>',
                'user_id' => 1,
                'status'  => 1,
            ],
            [
                'title'   => 'نظرات کاربران و مسابقه ها',
                'slug'    => 'نظرات-کاربران-و-مسابقه-ها',
                'content' => '<ol><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li></ol>',
                'user_id' => 1,
                'status'  => 1,
            ],
            [
                'title'   => 'سیاست قیمت گذاری',
                'slug'    => 'سیاست-قیمت-گذاری',
                'content' => '<ol><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li></ol>',
                'user_id' => 1,
                'status'  => 1,
            ],
            [
                'title'   => 'تبلیغات و گسترش مسابقه',
                'slug'    => 'تبلیغات-و-گسترش-مسابقه',
                'content' => '<ol><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li><li>لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متونبلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع باهدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و سه درصد گذشته، حال و آینده شناخت فراوان جامعه ومتخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگپیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایطسخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجودطراحی اساسا مورد استفاده قرار گیرد.</li></ol>',
                'user_id' => 1,
                'status'  => 1,
            ],
        ];
        DB::table('rules')->insert($rules);

        $consoles = [
            [
                'name'   => 'PC',
                'faName' => 'کامپیوتر',
                'slug'   => 'pc',
                'icon'   => '<i class="icon-play-station-controller"></i>',
            ],
            [
                'name'   => 'Playstation 5',
                'faName' => 'پلی استیشن 5',
                'slug'   => 'ps5',
                'icon'   => '<i class="icon-play-station-controller"></i>',
            ],
            [
                'name'   => 'Xbox',
                'faName' => 'ایکس باکس',
                'slug'   => 'xbox',
                'icon'   => '<i class="icon-play-station-controller"></i>',
            ],
        ];
        DB::table('consoles')->insert($consoles);
        $consolables = [
            [
                'console_id'      => '1',
                'consolable_type' => 'Game',
                'consolable_id'   => '2',
            ],
            [
                'console_id'      => '2',
                'consolable_type' => 'Game',
                'consolable_id'   => '2',
            ],
            [
                'console_id'      => '1',
                'consolable_type' => 'Game',
                'consolable_id'   => '3',
            ],
            [
                'console_id'      => '3',
                'consolable_type' => 'Game',
                'consolable_id'   => '2',
            ],
            [
                'console_id'      => '3',
                'consolable_type' => 'Game',
                'consolable_id'   => '2',
            ],
            [
                'console_id'      => '2',
                'consolable_type' => 'Game',
                'consolable_id'   => '3',
            ],
            [
                'console_id'      => '1',
                'consolable_type' => 'Competitions',
                'consolable_id'   => '1',
            ],
            [
                'console_id'      => '1',
                'consolable_type' => 'Competitions',
                'consolable_id'   => '2',
            ],
            [
                'console_id'      => '1',
                'consolable_type' => 'Competitions',
                'consolable_id'   => '3',
            ],
            [
                'console_id'      => '2',
                'consolable_type' => 'Competitions',
                'consolable_id'   => '1',
            ],
            [
                'console_id'      => '2',
                'consolable_type' => 'Competitions',
                'consolable_id'   => '2',
            ],
            [
                'console_id'      => '2',
                'consolable_type' => 'Competitions',
                'consolable_id'   => '3',
            ],
            [
                'console_id'      => '3',
                'consolable_type' => 'Competitions',
                'consolable_id'   => '1',
            ],
            [
                'console_id'      => '3',
                'consolable_type' => 'Competitions',
                'consolable_id'   => '2',
            ],
            [
                'console_id'      => '3',
                'consolable_type' => 'Competitions',
                'consolable_id'   => '3',
            ],
        ];
        DB::table('consolables')->insert($consolables);

        $tickets = [
            [
                'subject' => 'مشکل فنی واسم پیش اومده',
                'user_id' => 2,
                'status'  => 1,
            ],
            [
                'subject' => 'درخواست واریز به حساب',
                'user_id' => 3,
                'status'  => 1,
            ],
        ];
        DB::table('tickets')->insert($tickets);

        $ticket_messages = [
            [
                'ticket_id'  => 1,
                'user_id'    => 2,
                'content'    => json_encode(['text' => 'سلام وقت بخیر متاسفانه نمیتونم داخل مسابقه شرکت کنم']),
                'created_at' => date('Y-m-d H:i:s', (time() - 2592000)),
            ],
            [
                'ticket_id'  => 1,
                'user_id'    => 1,
                'content'    => json_encode(['text' => 'سلام دوست عزیز مشکل برطرف شد']),
                'created_at' => date('Y-m-d H:i:s', (time() - 2592000)),
            ],
            [
                'ticket_id'  => 2,
                'user_id'    => 3,
                'content'    => json_encode(['text' => 'سلام بی زحمت موجودی حسابم رو به کارتم واریز کنید']),
                'created_at' => date('Y-m-d H:i:s', (time() - 2592000)),
            ],
            [
                'ticket_id'  => 2,
                'user_id'    => 1,
                'content'    => json_encode(['text' => 'سلام وقت بخیر ، درخواست واریز صادر شد']),
                'created_at' => date('Y-m-d H:i:s', (time() - 2592000)),
            ],
        ];

        DB::table('ticket_messages')->insert($ticket_messages);
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OptionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        //اطلاعات پیشفرض شبکه های اجتماعی
        $socials = [
            ['type' => 'social', 'id' => 'instagram', 'name' => 'اینستاگرام', 'url' => 'https://instagram.com/', 'icon' => '<i class="icon-instagram"></i>'],
            ['type' => 'social', 'id' => 'telegram', 'name' => 'تلگرام', 'url' => 'https://t.me/', 'icon' => '<i class="icon-telegram"></i>'],
            ['type' => 'social', 'id' => 'twitch', 'name' => 'توییچ', 'url' => 'https://twitch.com/', 'icon' => '<i class="icon-exclamation_mark_border"></i>'],
            ['type' => 'gamePlatform', 'id' => 'steam', 'name' => 'استیم', 'url' => 'https://steamcommunity.com/id/', 'icon' => '<i class="icon-exclamation_mark_border"></i>'],
        ];

        $gamePictures = [
            'maxCount'  => '5',
            'maxSize'   => '10048',
            'cropSizes' => [
                'modal'    => ['w' => '750', 'h' => '421'],
                'thumb'    => ['w' => '420', 'h' => '160'],
                'dropzone' => ['w' => '120', 'h' => '120'],
                'lg-banner' => ['w' => '1500', 'h' => '268'],

            ],
        ];

        $eventPictures = [
            'maxCount'  => '5',
            'maxSize'   => '10120',
            'cropSizes' => [
                'modal'    => ['w' => '750', 'h' => '421'],
                'thumb'    => ['w' => '200', 'h' => '200'],
                'dropzone' => ['w' => '120', 'h' => '120'],
            ],
        ];

        $blogPostPictures = [
            'maxCount'  => '20',
            'maxSize'   => '80120',
            'cropSizes' => [
                'modal'    => ['w' => '750', 'h' => '421'],
                'thumb'    => ['w' => '420', 'h' => '160'],
                'dropzone' => ['w' => '120', 'h' => '120'],
                'xs-thumb' => ['w' => '143', 'h' => '87'],
                'sm-thumb' => ['w' => '291', 'h' => '156'],
                'md-thumb' => ['w' => '730', 'h' => '439'],
                'lg-thumb' => ['w' => '1500', 'h' => '442'],
            ],
        ];

        $pagePictures = [
            'maxCount'  => '20',
            'maxSize'   => '4048',
            'cropSizes' => [
                'modal'    => ['w' => '750', 'h' => '421'],
                'thumb'    => ['w' => '420', 'h' => '160'],
                'dropzone' => ['w' => '120', 'h' => '120'],
            ],
        ];


        $userFeatures = [
            2 => [
                'title'           => 'کاربران معمولی',
                'ads'             => true,
                'maxParticipants' => 100,
            ],
            3 => [
                'title'           => 'کاربران پرو',
                'ads'             => false,
                'maxParticipants' => 500,
            ],
        ];

        $levels = [
            'قهرمانی'      => 40,
            'حرفه ای'      => 20,
            'نیمه حرفه ای' => 10,
            'معمولی'       => 5,
            'مقدماتی'      => 0,
        ];

        // آپشن های مربوط به قالب
        $themeOptions = [
            // متن های در آتوریت میتوانیم ...
            'weCan' => [
                'پلتفرم براکت  ایجاد کنیم ☺',
                'با رقابت در مسابقات حرفه ای شویم',
            ],
            'home' => [
                'howWorks' => [
                    [
                        'icon'        => '<i class="icon-add-user"></i>',
                        'title'       => 'ثبت نام',
                        'button'      => 'ثبت نام کنید',
                        'url'         => '/register',
                        'description' => 'تست',
                    ],
                    [
                        'icon'   => '<i class="icon-add-user"></i>',
                        'title'  => 'ثبت نام',
                        'button' => 'ثبت نام کنید',
                        'url'    => '/register',
                    ],
                    [
                        'icon'   => '<i class="icon-add-user"></i>',
                        'title'  => 'ثبت نام',
                        'button' => 'ثبت نام کنید',
                        'url'    => '/register',
                    ],
                    [
                        'icon'   => '<i class="icon-add-user"></i>',
                        'title'  => 'ثبت نام',
                        'button' => 'ثبت نام کنید',
                        'url'    => '/register',
                    ],
                    [
                        'icon'   => '<i class="icon-add-user"></i>',
                        'title'  => 'ثبت نام',
                        'button' => 'ثبت نام کنید',
                        'url'    => '/register',
                    ],
                    [
                        'icon'   => '<i class="icon-add-user"></i>',
                        'title'  => 'ثبت نام',
                        'button' => 'ثبت نام کنید',
                        'url'    => '/register',
                    ],
                ],
                'support' => [
                    'chats' => [
                        [
                            'is_support' => 1,
                            'text'       => 'سلام ، چطور می توانیم به شما کمک کنیم ؟',
                        ],
                        [
                            'is_support' => 0,
                            'text'       => 'من میخوام تو سایت ثبت نام کنم',
                        ],
                        [
                            'is_support' => 0,
                            'text'       => 'لطفا راهنماییم کنید',
                        ],
                        [
                            'is_support' => 1,
                            'text'       => 'از صفحه اصلی روی حساب کاربری کلیک کنید سپس روی حساب کاربری ندارم (ثبت نام) کلیک کنید',
                        ],
                        [
                            'is_support' => 0,
                            'text'       => 'ممنون',
                        ],
                        [
                            'is_support' => 1,
                            'text'       => 'خواهش میکنم',
                        ],
                    ],
                    'url'         => 'tel:09121234567',
                    'icon'        => '<i class="icon-phone-fill"></i>',
                    'description' => null,
                ],
                'popularGames' => [
                    [
                        'title'   => 'DOTA2GAME',
                        'url'     => '/g/dota2',
                        'icon'    => '/assets/img/Layer_171_copy.png',
                        'picture' => '/assets/img/2-layers.png',
                    ],
                    [
                        'title'   => 'DOTA2GAME',
                        'url'     => '/g/dota2',
                        'icon'    => '/assets/img/Layer_171_copy.png',
                        'picture' => '/assets/img/2-layers.png',
                    ],
                    [
                        'title'   => 'DOTA2GAME',
                        'url'     => '/g/dota2',
                        'icon'    => '/assets/img/Layer_171_copy.png',
                        'picture' => '/assets/img/2-layers.png',
                    ],
                    [
                        'title'   => 'DOTA2GAME',
                        'url'     => '/g/dota2',
                        'icon'    => '/assets/img/Layer_171_copy.png',
                        'picture' => '/assets/img/2-layers.png',
                    ],
                    [
                        'title'   => 'DOTA2GAME',
                        'url'     => '/g/dota2',
                        'icon'    => '/assets/img/Layer_171_copy.png',
                        'picture' => '/assets/img/2-layers.png',
                    ],
                ],
                'brackets' => [
                    'description'    => ' لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع با هدف بهبود ابزارهای کاربردی می باشد. کتابهای زیادی در شصت و طراحان خلاقی و فرهنگ پیشرو در زبان فارسی ایجاد کرد. در این صورت می توان امید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایط سخت تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی طراحی اساسا مورد استفاده قرار گیرد. ',
                    'first-caption'  => 'تنها یکی از ابزار های آتوریت است',
                    'second-caption' => 'از بازی خود لذت ببرید ، ما بقیه کارها را انجام خواهیم داد',
                    'showBracketOf'  => 3,
                    'lists'          => [
                        [
                            'title' => 'یک نوع انتخاب کنید',
                            'items' => ['دو مرحله ایی', 'رایگان برای همه', 'دو مرحله ایی', 'رایگان برای همه'],
                        ],
                        [
                            'title' => 'یک نوع انتخاب کنید',
                            'items' => ['رایگان برای همه', 'دو مرحله ایی', 'رایگان برای همه', 'دو مرحله ایی'],
                        ],
                        [
                            'title' => 'یک نوع انتخاب کنید',
                            'items' => ['دو مرحله ایی', 'رایگان برای همه', 'دو مرحله ایی', 'رایگان برای همه'],
                        ],
                    ],
                ],
                'bestPlayers' => [
                    'from' => [1, 2, 3, 4], //Game ID's
                ],
                'sponsors' => [
                    [
                        'name'    => 'بانک ملت',
                        'picture' => '/assets/img/bnk-melat.png',
                    ],
                    [
                        'name'    => 'مبین نت',
                        'picture' => '/assets/img/mobinnet.png',
                    ],
                    [
                        'name'    => 'تپسی',
                        'picture' => '/assets/img/Tap30.png',
                        'url'     => 'https://tapsi.ir',
                    ],
                ],
                'statistics' => [
                    [
                        'title' => 'مسابقات',
                        'icon'  => '<i class="icon-cup"></i>',
                        'count' => '550',
                    ],
                    [
                        'title' => 'مسابقات',
                        'icon'  => '<i class="icon-cup"></i>',
                        'count' => '550',
                    ],
                    [
                        'title' => 'مسابقات',
                        'icon'  => '<i class="icon-cup"></i>',
                        'count' => '550',
                    ],
                    [
                        'title' => 'مسابقات',
                        'icon'  => '<i class="icon-cup"></i>',
                        'count' => '550',
                    ],
                    [
                        'title' => 'مسابقات',
                        'icon'  => '<i class="icon-cup"></i>',
                        'count' => '550',
                    ],
                    [
                        'title' => 'مسابقات',
                        'icon'  => '<i class="icon-cup"></i>',
                        'count' => '550',
                    ],
                ],
            ],
            'header' => [
                'phone'   => ['021', '67618000'],
                'subMenu' => [
                    [
                        'text' => 'مجریان مسابقات',
                        'icon' => '<i class="icon-Building"></i>',
                        'url'  => '#',
                    ],
                    [
                        'text' => 'ایونت ها',
                        'icon' => '<i class="icon-map-mark"></i>',
                        'url'  => '#',
                    ],
                    [
                        'text' => 'مسابقات',
                        'icon' => '<i class="icon-cup"></i>',
                        'url'  => '#',
                    ],
                ],
            ],
            'footer' => [
                'description' => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولراوان جامعه و متخصصان را می طلبد تا با نرم افزارها شناخت بیشتری را برای طراحان رایانه ای عید داشت که تمام و دشواری موجود در ارائه راهکارها و شرایط سخت تایپ به پایان رسد وزمان ینی دستاوردهای اصلی و جوابگوی سوالات پیوسته اهل دنیای موجود طراحی اساسا مورد استفاده قرار گیرد.',
                'e-namad'     => '<img src="' . asset('assets/img/logo-e-nemad.png') . '">',
            ],
            'login' => [
                'sliderTabs' => [
                    [
                        'icon'  => '<i class="icon-cup"></i>',
                        'title' => 'تست',
                        'value' => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع با هدف بهبود طراحان تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالحی اساسا مورد استفاده قرار گیرد.',
                    ],
                    [
                        'icon'  => '<i class="icon-setting"></i>',
                        'title' => 'تست',
                        'value' => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع با هدف بهبود طراحان تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالحی اساسا مورد استفاده قرار گیرد.',
                    ],
                    [
                        'icon'  => '<i class="icon-help"></i>',
                        'title' => 'تست',
                        'value' => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع با هدف بهبود طراحان تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالحی اساسا مورد استفاده قرار گیرد.',
                    ],
                    [
                        'icon'  => '<i class="icon-user1"></i>',
                        'title' => 'تست',
                        'value' => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع با هدف بهبود طراحان تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالحی اساسا مورد استفاده قرار گیرد.',
                    ],
                    [
                        'icon'  => '<i class="icon-heart1"></i>',
                        'title' => 'تست',
                        'value' => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع با هدف بهبود طراحان تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالحی اساسا مورد استفاده قرار گیرد.',
                    ],
                    [
                        'icon'  => '<i class=" icon-star"></i>',
                        'title' => 'تست',
                        'value' => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع با هدف بهبود طراحان تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالحی اساسا مورد استفاده قرار گیرد.',
                    ],
                    [
                        'icon'  => '<i class="icon-back-to-prev-head"></i>',
                        'title' => 'تست',
                        'value' => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع با هدف بهبود طراحان تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالحی اساسا مورد استفاده قرار گیرد.',
                    ],
                    [
                        'icon'  => '<i class="icon-back-to-prev-head"></i>',
                        'title' => 'تست',
                        'value' => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع با هدف بهبود طراحان تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالحی اساسا مورد استفاده قرار گیرد.',
                    ],
                    [
                        'icon'  => '<i class="icon-chart"></i>',
                        'title' => 'تست',
                        'value' => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع با هدف بهبود طراحان تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالحی اساسا مورد استفاده قرار گیرد.',
                    ],
                    [
                        'icon'  => '<i class="icon-message2"></i>',
                        'title' => 'تست',
                        'value' => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع با هدف بهبود طراحان تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالحی اساسا مورد استفاده قرار گیرد.',
                    ],
                    [
                        'icon'  => '<i class="icon-windows"></i>',
                        'title' => 'تست',
                        'value' => 'لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی تکنولوژی مورد نیاز و کاربردهای متنوع با هدف بهبود طراحان تایپ به پایان رسد وزمان مورد نیاز شامل حروفچینی دستاوردهای اصلی و جوابگوی سوالحی اساسا مورد استفاده قرار گیرد.',
                    ],
                ],
            ],
            'blog' => [
                'headerSlogan'       => 'در رسانه خبری آتوریت تمام اتفاقات پلتفرم قدرتمند آتوریت برای علاقه مندان به مسابقه های اینترنتی پوشش داده می شود',
                'selectedCategories' => [7, 8, 9],
                'showPostsFrom'      => [9, 8, 7],
                'postsPerPage'       => 11,
            ],
            'competitions' => [
                'postPerPage' => 12,
            ],
            'sliders' => [
                'home' => [
                    [
                        'icon'           => '<i class="icon-cup"></i>',
                        'title'          => 'ایجاد مسابقه',
                        'picture'        => '/assets/img/Persian.png',
                        'headingPicture' => '/assets/img/2-layers (2).png',
                        'description'    => ' لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکهطراحان رایانه ای علی الخصوص طراحان خلاقی وطراحان',
                        'buttons'        => [
                            [
                                'content' => 'ایجاد مسابقه',
                                'icon'    => '<i class="icon-cup"></i>',
                                'url'     => '/',
                            ],
                            [
                                'content' => 'ایجاد <em>سازمان</em>',
                                'url'     => '/',
                            ],
                        ],
                    ],
                    [
                        'icon'           => '<i class="icon-cup"></i>',
                        'title'          => 'ایجاد مسابقه',
                        'picture'        => '/assets/img/Persian.png',
                        'headingPicture' => '/assets/img/2-layers (2).png',
                        'description'    => ' لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکهطراحان رایانه ای علی الخصوص طراحان خلاقی وطراحان',
                        'buttons'        => [
                            [
                                'content' => 'ایجاد مسابقه',
                                'icon'    => '<i class="icon-cup"></i>',
                            ],
                            [
                                'content' => 'ایجاد <em>سازمان</em>',
                            ],
                        ],
                    ],
                    [
                        'icon'           => '<i class="icon-cup"></i>',
                        'title'          => 'ایجاد مسابقه',
                        'picture'        => '/assets/img/Persian.png',
                        'headingPicture' => '/assets/img/2-layers (2).png',
                        'description'    => ' لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکهطراحان رایانه ای علی الخصوص طراحان خلاقی وطراحان',
                        'buttons'        => [
                            [
                                'content' => 'ایجاد مسابقه',
                                'icon'    => '<i class="icon-cup"></i>',
                            ],
                            [
                                'content' => 'ایجاد <em>سازمان</em>',
                            ],
                        ],
                    ],
                    [
                        'icon'           => '<i class="icon-cup"></i>',
                        'title'          => 'ایجاد مسابقه',
                        'picture'        => '/assets/img/Persian.png',
                        'headingPicture' => '/assets/img/2-layers (2).png',
                        'description'    => ' لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکهطراحان رایانه ای علی الخصوص طراحان خلاقی وطراحان',
                        'buttons'        => [
                            [
                                'content' => 'ایجاد مسابقه',
                                'icon'    => '<i class="icon-cup"></i>',
                            ],
                            [
                                'content' => 'ایجاد <em>سازمان</em>',
                            ],
                        ],
                    ],
                    [
                        'icon'           => '<i class="icon-cup"></i>',
                        'title'          => 'ایجاد مسابقه',
                        'picture'        => '/assets/img/Persian.png',
                        'headingPicture' => '/assets/img/2-layers (2).png',
                        'description'    => ' لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از طراحان گرافیک است. چاپگرها و متون بلکهطراحان رایانه ای علی الخصوص طراحان خلاقی وطراحان',
                        'buttons'        => [
                            [
                                'content' => 'ایجاد مسابقه',
                                'icon'    => '<i class="icon-cup"></i>',
                            ],
                            [
                                'content' => 'ایجاد <em>سازمان</em>',
                            ],
                        ],
                    ],
                ],
                'blog' => [
                    [
                        'picture'     => '/assets/img/slider-blog.png',
                        'title'       => 'مسابقات هیجانی شهریور ماه',
                        'url'         => '/',
                        'description' => 'توضیحات',
                        'sponsors'    => [
                            ['name' => 'بانک ملی', 'picture' => '/assets/img/sponsor.png'],
                        ],
                    ],
                    [
                        'picture'     => '/assets/img/slider-blog.png',
                        'title'       => 'مسابقات هیجانی آذر ماه',
                        'url'         => '/',
                        'description' => 'توضیحات',
                    ],
                ],
            ],
            'banners' => [
                'home' => [
                    'first'  => ['w' => 527, 'h' => 188, 'url' => '/', 'picture' => '/assets/img/bnr.png', 'active' => true],
                    'second' => ['w' => 527, 'h' => 188, 'url' => '/', 'picture' => '/assets/img/bnr.png', 'active' => true],
                    'third'  => ['w' => 527, 'h' => 188, 'url' => '/', 'picture' => '/assets/img/bnr.png', 'active' => true],
                ],
                'blog' => [
                    'first'         => ['w' => 1500, 'h' => 228, 'url' => '/', 'picture' => '/assets/img/baner-blog.png', 'active' => true],
                    'second'        => ['w' => 1500, 'h' => 228, 'url' => '/', 'picture' => '/assets/img/baner-blog.png', 'active' => true],
                    'third'         => ['w' => 1500, 'h' => 228, 'url' => '/', 'picture' => '/assets/img/baner-blog.png', 'active' => true],
                    'single-first'  => ['w' => 317, 'h' => 110, 'url' => '/', 'picture' => '/assets/img/baner-single.png', 'active' => true],
                    'single-second' => ['w' => 527, 'h' => 188, 'url' => '/', 'picture' => '/assets/img/bnr.png', 'active' => true],
                    'single-third'  => ['w' => 527, 'h' => 188, 'url' => '/', 'picture' => '/assets/img/bnr.png', 'active' => true],
                    'single-fourth' => ['w' => 527, 'h' => 188, 'url' => '/', 'picture' => '/assets/img/bnr.png', 'active' => true],
                    'single-fifth'  => ['w' => 527, 'h' => 188, 'url' => '/', 'picture' => '/assets/img/bnr.png', 'active' => true],
                ],
                'games' => [
                    'first'  => ['w' => 1500, 'h' => 228, 'url' => '/', 'picture' => '/assets/img/baner-blog.png', 'active' => true],
                    'second' => ['w' => 1500, 'h' => 228, 'url' => '/', 'picture' => '/assets/img/baner-blog.png', 'active' => true],
                    'third'  => ['w' => 1500, 'h' => 228, 'url' => '/', 'picture' => '/assets/img/baner-blog.png', 'active' => true],
                ],
            ],
            'about' => [
                'head' => [
                    'logo'           => '/assets/img/auth-omage.png',
                    'title'          => 'خدمات با کیفیت بالا با پشـتیبانی خوب ، یک ترکیب جواب است',
                    'first-caption'  => '24 ساعـــــت روز ، 7 روز هفتــــه ، 365 روز ســـــال در خدمت شما هستیم',
                    'second-caption' => 'ایـن تـاج بــردنی است',
                ],
                'awards' => [
                    [
                        'title'       => 'لوح افتخار کارآفرینی و سایت برتر',
                        'description' => '1400',
                        'picture'     => '/assets/img/award.png',
                    ],
                    [
                        'title'       => 'لوح افتخار کارآفرینی و سایت برتر',
                        'description' => '1400',
                        'picture'     => '/assets/img/award.png',
                    ],
                    [
                        'title'       => 'لوح افتخار کارآفرینی و سایت برتر',
                        'description' => '1400',
                        'picture'     => '/assets/img/award.png',
                    ],
                    [
                        'title'       => 'لوح افتخار کارآفرینی و سایت برتر',
                        'description' => '1400',
                        'picture'     => '/assets/img/award.png',
                    ],
                    [
                        'title'       => 'لوح افتخار کارآفرینی و سایت برتر',
                        'description' => '1400',
                        'picture'     => '/assets/img/award.png',
                    ],
                    [
                        'title'       => 'لوح افتخار کارآفرینی و سایت برتر',
                        'description' => '1400',
                        'picture'     => '/assets/img/award.png',
                    ],
                ],
                'team' => [
                    [
                        'name'     => 'وحید دانافرد',
                        'position' => 'مدیرعامل',
                        'picture'  => '/assets/img/team1.png',
                        'socials'  => [
                            'instagram' => 'https://instagram.com',
                            'linkedin'  => 'https://www.linkedin.com',
                        ],
                    ],
                    [
                        'name'     => 'وحید دانافرد',
                        'position' => 'مدیرعامل',
                        'picture'  => '/assets/img/team1.png',
                        'socials'  => [
                            'instagram' => 'https://instagram.com',
                            'linkedin'  => 'https://www.linkedin.com',
                        ],
                    ],
                    [
                        'name'     => 'وحید دانافرد',
                        'position' => 'مدیرعامل',
                        'picture'  => '/assets/img/team1.png',
                        'socials'  => [
                            'instagram' => 'https://instagram.com',
                            'linkedin'  => 'https://www.linkedin.com',
                        ],
                    ],
                    [
                        'name'     => 'وحید دانافرد',
                        'position' => 'مدیرعامل',
                        'picture'  => '/assets/img/team1.png',
                        'socials'  => [
                            'instagram' => 'https://instagram.com',
                            'linkedin'  => 'https://www.linkedin.com',
                        ],
                    ],
                    [
                        'name'     => 'وحید دانافرد',
                        'position' => 'مدیرعامل',
                        'picture'  => '/assets/img/team1.png',
                        'socials'  => [
                            'instagram' => 'https://instagram.com',
                            'linkedin'  => 'https://www.linkedin.com',
                        ],
                    ],
                ],
            ],
        ];

        $options = [
            ['key' => 'appName', 'value' => 'آتوریت'],
            ['key' => 'appUrl', 'value' => config('app.url', 'http://localhost')],
            ['key' => 'appExcerpt', 'value' => 'ساخته شده با لاراول'],
            ['key' => 'appDescription', 'value' => 'توضیحات سایت'],
            ['key' => 'OTPtype', 'value' => false],
            ['key' => 'smtp_server', 'value' => ''],
            ['key' => 'smtp_user', 'value' => ''],
            ['key' => 'smtp_pass', 'value' => ''],
            ['key' => 'smtp_port', 'value' => 587],
            ['key' => 'appTags', 'value' => ''],
            ['key' => 'appLogo', 'value' => '/uploads/assets/logo.png'],
            ['key' => 'appSmLogo', 'value' => '/uploads/assets/logo-sm.png'],
            ['key' => 'appFavicon', 'value' => '/assets/admin/img/brand/favicon.ico'],
            ['key' => 'feePercentage', 'value' => '5'],
            ['key' => 'cashBack', 'value' => '5'],

            // Gateways //
            ['key' => 'gateway', 'value' => json_encode([
                'default' => 'idpay',
                'drivers' => [
                    'idpay' => [
                        'name'        => 'آیدی پی',
                        'description' => 'API Key یا Merchant ID دریافتی از درگاه را وارد کنید',
                        'config'      => [
                            'merchantId' => '',
                        ],
                    ],
                    'zarinpal' => [
                        'name'        => 'زرین پال',
                        'description' => 'API Key یا Merchant ID دریافتی از درگاه را وارد کنید',
                        'config'      => [
                            'merchantId' => '',
                        ],
                    ],
                    'payping' => [
                        'name'        => 'پی‌پینگ',
                        'description' => 'API Key یا Merchant ID دریافتی از درگاه را وارد کنید',
                        'config'      => [
                            'merchantId' => '',
                        ],
                    ],
                    'asanpardakht' => [
                        'name'        => 'آسان پرداخت',
                        'description' => 'نام کاربری و رمز عبور و Merchant ID دریافتی از درگاه را وارد کنید',
                        'config'      => [
                            'username'         => '',
                            'password'         => '',
                            'merchantConfigID' => '',
                        ],
                    ],
                    'behpardakht' => [
                        'name'        => 'به پرداخت',
                        'description' => 'نام کاربری و رمز عبور و Merchant ID دریافتی از درگاه را وارد کنید',
                        'config'      => [
                            'username'   => '',
                            'password'   => '',
                            'terminalId' => '',
                        ],
                    ],
                    'sepehr' => [
                        'name'        => 'سپهر (صادرات)',
                        'description' => 'API Key یا Merchant ID دریافتی از درگاه را وارد کنید',
                        'config'      => [
                            'terminalId' => '',
                        ],
                    ],
                ],
            ])],
            ['key' => 'socials', 'value' => json_encode($socials)],
            ['key' => 'eventPictures', 'value' => json_encode($eventPictures)],
            ['key' => 'gamePictures', 'value' => json_encode($gamePictures)],
            ['key' => 'blogPostPictures', 'value' => json_encode($blogPostPictures)],
            ['key' => 'pagePictures', 'value' => json_encode($pagePictures)],
            ['key' => 'userFeatures', 'value' => json_encode($userFeatures)],
            ['key' => 'loginWithGoogle', 'value' => '0'],
            ['key' => 'loginWithFacebook', 'value' => '0'],
            ['key' => 'loginWithDiscord', 'value' => '0'],
            ['key' => 'useCoupons', 'value' => '1'],
            ['key' => 'googleClientId', 'value' => ''],
            ['key' => 'googleClientSecret', 'value' => ''],
            ['key' => 'googleClientRedirect', 'value' => rtrim(config('app.url', 'http://localhost'), '/') . '/login/google/callback'],
            ['key' => 'discordClientId', 'value' => ''],
            ['key' => 'discordClientSecret', 'value' => ''],
            ['key' => 'discordClientRedirect', 'value' => rtrim(config('app.url', 'http://localhost'), '/') . '/login/discord/callback'],
            ['key' => 'facebookClientId', 'value' => ''],
            ['key' => 'facebookClientSecret', 'value' => ''],
            ['key' => 'facebookClientRedirect', 'value' => rtrim(config('app.url', 'http://localhost'), '/') . '/login/facebook/callback'],
            ['key' => 'commentsAutoConfirm', 'value' => '1'],
            ['key' => 'commentsActivate', 'value' => '1'],
            ['key' => 'levels', 'value' => json_encode($levels)],
            ['key' => 'themeOptions', 'value' => json_encode($themeOptions)],
            ['key' => 'require_meli_authentication', 'value' => '0'],
            ['key' => 'require_bankCart_authentication', 'value' => '0'],
            ['key' => 'require_bankAccountNumber_authentication', 'value' => '0'],
            ['key' => 'require_bankName_authentication', 'value' => '0'],
            ['key' => 'require_bankSheba_authentication', 'value' => '0'],
            ['key' => 'require_meliPic_authentication', 'value' => '0'],
            ['key' => 'require_selfiPic_authentication', 'value' => '0'],

            // Unconfigured installations must not enable competition types before review.
            ['key' => 'RegularTypes', 'value' => json_encode([])],
            ['key' => 'VipTypes', 'value' => json_encode([])],
            ['key' => 'regularCapacity', 'value' => '100'],
            ['key' => 'VIPCapacity', 'value' => '500'],
            ['key' => 'VIPEliminationCapacity', 'value' => '0'],
            ['key' => 'VIPGroupCapacity', 'value' => '0'],
            ['key' => 'VIPLeagueCapacity', 'value' => '0'],
            ['key' => 'regularEntryPrice', 'value' => '0'],
            ['key' => 'VIPEntryPrice', 'value' => '0'],
            ['key' => 'regularMaxAwards', 'value' => '0'],
            ['key' => 'VIPMaxAwards', 'value' => '0'],
            ['key' => 'regularMaxMonthlyCompetitions', 'value' => '0'],
            ['key' => 'vipMaxMonthlyCompetitions', 'value' => '0'],
            ['key' => 'regularCommission', 'value' => '0'],
            ['key' => 'vipCommission', 'value' => '0'],
            ['key' => 'SMSCommission', 'value' => '0'],
            ['key' => 'cansel_time_range_online', 'value' => '0'],
            ['key' => 'cansel_time_range_offline', 'value' => '0'],
            ['key' => 'cansel_site_porsant', 'value' => '0'],
            ['key' => 'active_authentication', 'value' => '0'],
            ['key' => 'deactivate_system', 'value' => '0'],
            ['key' => 'search_console_meta', 'value' => ''],
            ['key' => 'analytics_meta', 'value' => ''],
        ];

        // Only add missing keys; never reset existing admin settings.
        foreach ($options as $option) {
            if (!DB::table('options')->where('key', $option['key'])->exists()) {
                DB::table('options')->insert($option);
            }
        }
    }
}

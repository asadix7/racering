<?php

use App\Events\PostUserTaged;
use App\Events\UserTaged;
use App\Notifications\Admin\WithdrawRequest;
use App\Notifications\competition\CapacityPercentageCompetitionNotification;
use App\Notifications\competition\CompetitionAnnouncements;
use App\Notifications\competition\CompetitionChangedNotification;
use App\Notifications\competition\CreateCompetition;
use App\Notifications\InvitedNotifications;
use App\Notifications\Match\DeadLineOfMatchesSet;
use App\Notifications\Match\MatchTimeSet;
use App\Notifications\Match\SetMatchStartTimeByOwnerNotification;
use App\Notifications\Match\SetResultCompetitionNotification;
use App\Notifications\NewAnnouncement;
use App\Notifications\NewTweetProfile;
use App\Notifications\NewTweetProfileFlowers;
use App\Notifications\Restricted;
use App\Notifications\SetMatchStartTimeByCompetitor;
use App\Notifications\TweetReply;
use App\Notifications\UnRestricted;
use App\Notifications\User\AuthNotifications;
use App\Notifications\User\AwardsNotifications;
use App\Notifications\User\FAQChangedNotification;
use App\Notifications\User\FollowNotifications;
use App\Notifications\User\LikeDislikeNotifications;
use App\Notifications\User\LoseTheMatchNotifications;
use App\Notifications\User\TicketChangedNotification;
use App\Notifications\User\UserSettingsChangedNotification;
use App\Notifications\UserHashtag;
use App\Notifications\WithdrawFailed;
use App\Notifications\WithdrawSuccess;

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application. This value is used when the
    | framework needs to place the application's name in a notification or
    | any other location as required by the application or its packages.
    |
    */

    'name' => 'آتوریت',

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */


    'debug'      => (bool) env('APP_DEBUG', false),
    'debug_hide' => [
        '_COOKIE' => array_keys($_COOKIE),
        '_SERVER' => array_keys($_SERVER),
        '_ENV'    => array_keys($_ENV),
    ],

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | your application so that it is used when running Artisan tasks.
    |
    */

    'url' => env('APP_URL', 'http://localhost:8000'),

    'asset_url' => env('ASSET_URL'),

    'uploads_folder' => env('UPLOADS_FOLDER', 'uploads'),

    'excerpt' => 'ساخته شده با لاراول',

    'description' => 'ساخته شده با لاراول',

    'tags' => '',

    'logo' => '/uploads/assets/logo.png',

    'logo-sm' => '/uploads/assets/logo-sm.png',

    'favicon' => '/assets/admin/img/brand/favicon.ico',

    'nav-menu' => [],

    'map_api_key' => env('MAP_API_KEY'),

    // کد پترن پیامک نتیجه بررسی مسابقه (متغیرها: tornument, status) - باید در پنل IPPanel ساخته شود
    'competitionApprovalSmsPattern' => env('SMS_PATTERN_COMPETITION_APPROVAL', ''),
    'IPPanel_sms_key' => env('IPPANEL_API_KEY'),

    // Media Drivers
    'media' => [
        'users' => [
            'disk'        => 'public',
            'storeIn'     => 'users',
            'validMimes'  => ['jpg', 'jpeg', 'png'],
            'maxFiles'    => 5,
            'maxFileSize' => 2048,
            'cropSizes'   => [
                'big'       => ['w' => '500', 'h' => '500'],
                'small'     => ['w' => '200', 'h' => '200'],
                'xs'        => ['w' => '69', 'h' => '69'],
                'lg-banner' => ['w' => '1500', 'h' => '268'],
            ],
        ],
        'games' => [
            'disk'        => 'public',
            'storeIn'     => 'games',
            'validMimes'  => ['jpg', "JPG", 'jpeg', 'png', 'webp', 'mp4', 'mp3', 'avi', 'mkv', 'mov'],
            'maxFiles'    => 20,
            'maxFileSize' => 20480,
            'cropSizes'   => [
                'modal'    => ['w' => '750', 'h' => '421'],
                'thumb'    => ['w' => '420', 'h' => '160'],
                'dropzone' => ['w' => '120', 'h' => '120'],
                'lg-banner' => ['w' => '1500', 'h' => '268'],
            ],
        ],
        'competitions' => [
            'disk'        => 'public',
            'storeIn'     => 'competitions',
            'validMimes'  => ['jpg', 'webp','jpeg', 'png', 'mp4', 'avi', 'mkv', 'jpg','mov'],
            'maxFiles'    => 10,
            'maxFileSize' => 10240,
            'proMaxVideoSize' => 102400,
            'cropSizes'   => [
                'modal'           => ['w' => '750', 'h' => '421'],
                'thumb'           => ['w' => '200', 'h' => '200'],
                'dropzone'        => ['w' => '120', 'h' => '120'],
                'xs-thumb'        => ['w' => '297', 'h' => '116'],
                'sm-thumb'        => ['w' => '354', 'h' => '130'],
                'gallery-preview' => ['w' => '470', 'h' => '268'],
                'lg-banner'       => ['w' => '1500', 'h' => '228'],
            ],
        ],
        'blogPosts' => [
            'disk'        => 'public',
            'storeIn'     => 'blog',
            'validMimes'  => ['jpg', 'jpeg', 'png', 'webp', 'mp4', 'mp3', 'avi', 'mkv', 'mov'],
            'maxFiles'    => 20,
            'maxFileSize' => 20480,
            'cropSizes'   => [
                'modal'    => ['w' => '750', 'h' => '421'],
                'thumb'    => ['w' => '420', 'h' => '160'],
                'dropzone' => ['w' => '120', 'h' => '120'],
                'xs-thumb' => ['w' => '143', 'h' => '87'],
                'sm-thumb' => ['w' => '291', 'h' => '156'],
                'md-thumb' => ['w' => '730', 'h' => '439'],
                'lg-thumb' => ['w' => '1500', 'h' => '442'],
            ],
        ],
        'pages' => [
            'disk'        => 'public',
            'storeIn'     => 'pages',
            'validMimes'  => ['jpg', 'jpeg', 'png', 'mp4', 'mp3', 'avi', 'mkv', 'mov'],
            'maxFiles'    => 20,
            'maxFileSize' => 20480,
            'cropSizes'   => [
                'modal'    => ['w' => '750', 'h' => '421'],
                'thumb'    => ['w' => '420', 'h' => '160'],
                'dropzone' => ['w' => '120', 'h' => '120'],
            ],
        ],
        'events' => [
            'disk'        => 'public',
            'storeIn'     => 'events',
            'validMimes'  => ['jpg', 'jpeg', 'png'],
            'maxFiles'    => 10,
            'maxFileSize' => 10240,
            'cropSizes'   => [
                'modal'     => ['w' => '750', 'h' => '421'],
                'thumb'     => ['w' => '200', 'h' => '200'],
                'dropzone'  => ['w' => '120', 'h' => '120'],
                'xs-thumb'  => ['w' => '297', 'h' => '116'],
                'sm-thumb'  => ['w' => '354', 'h' => '130'],
                'lg-banner' => ['w' => '1500', 'h' => '228'],
            ],
        ],
        'tweets' => [
            'disk'      => 'public',
            'storeIn'   => 'users',
            'cropSizes' => [
                'preview' => ['w' => '500', 'h' => '500'],
            ],
        ],
    ],

    // انواع مسابقات
    'competitionTypes' => [
        1 => [
            'type_id' => 1,
            'name'    => 'تک حذفی',
            'slug'    => 'elimination',
        ],
        2 => [
            'type_id' => 2,
            'name'    => 'لیگ',
            'slug'    => 'league',

        ],
        3 => [
            'type_id' => 3,
            'name'    => 'گروهی ',
            'slug'    => 'group',

        ],
    ],
    'competitionTypesSlug' => [
        "elimination" => [
            'type_id' => 1,
            'name'    => 'تک حذفی',
        ],
        "league" => [
            'type_id' => 2,
            'name'    => 'لیگ',
        ],
        "group" => [
            'type_id' => 3,
            'name'    => 'گروهی ',
        ],
    ],

    // انواع کاربران
    'userTypes' => [
        [
            'id'   => 0,
            'name' => 'بن شده',
        ],
        [
            'id'   => 1,
            'name' => 'مدیر',
        ],
        [
            'id'   => 2,
            'name' => 'کاربر',
        ],
        [
            'id'   => 3,
            'name' => 'پشتیبان',
        ],


    ],

    // دلایل بلوکه شدن پول
 /*   'frozenAsset' => [
        'as_award'           => 'مبلغ جایزه بلوکه شده',
        'cancellation_price' => 'مبلغ کنسل کردن مسابقه بلوکه شده',
        'as_enter'           => 'ورودی',
        'withdraw_request'   => 'درخواست برداشت',
        'discount'   => '  بلاک شده بخاطر  ساخت کد تخیفیف شرکت در مسابقه',
       // 'Profit_competition' => 'سهم شمااز شرکنندگان مسابقه',
    ],*/
    'frozenStatuses' => [
        0 => [
            'status_id' => 0,
            'name'      => 'رد شده',
        ],
        1 => [
            'status_id' => 1,
            'name'      => 'در حال بررسی',
        ],
        2 => [
            'status_id' => 2,
            'name'      => 'تایید شده',
        ],
        3 => [
            'status_id' => 3,
            'name'      => 'لغو شده وبازگشت شده',
        ],
    ],

    //جنسیت ها
    'genders' => [
        0 => [
            'prefix' => '',
            'name'   => 'نامشخص',
        ],
        1 => [
            'prefix' => 'Mr.',
            'name'   => 'آقا',
        ],
        2 => [
            'prefix' => 'Mrs.',
            'name'   => 'خانم',
        ],
    ],
    //وضعیت نمایش پروفایل
    'profile_visibility' => [
        0 => [
            'name' => 'عمومی',
        ],
        1 => [
            'name' => 'خصوصی',
        ],
    ],
    //وضعیت نمایش حساب کاربری
    'account_visibility' => [
        0 => [
            'name' => 'حذف حساب کاربری',
        ],
        1 => [
            'name' => 'غیرفعال کردن حساب کاربری',
        ],
    ],

    //داشبورد
    'dashboard' => [
        'notificationTypes' => [
            \App\Notifications\Team\TeamFollowerNotice::class,
            \App\Notifications\Team\TeamMembershipFinanceNotice::class,
            \App\Notifications\Team\TeamMembershipNotice::class,
            CreateCompetition::class, // مسابقه ایجاد شد
            InvitedNotifications::class, // دعوت نامه
            \App\Notifications\competition\CompetitionAdminInvitedNotification::class, // دعوت ادمین مسابقه
            \App\Notifications\competition\CompetitionAdminRespondedNotification::class, // پاسخ به دعوت ادمین
            \App\Notifications\NewAnnouncement::class, //اطلاعیه های ادیمن
            \App\Notifications\WithdrawFailed::class, // نتیجه برداشت ناموفق
            \App\Notifications\WithdrawSuccess::class, // نتیجه برداشت موفق
            \App\Notifications\NewTweetProfile::class, // تویت جدید روی پروفایل شما
            \App\Notifications\NewTweetProfileFlowers::class, // تویت جدید روی پروفایل flowers
            \App\Notifications\TweetReply::class, // پاسخ جدید به تویت
            \App\Notifications\BlogCommentInteraction::class, // پاسخ یا لایک نظر بلاگ
            \App\Notifications\Restricted::class, // محرومیت از مسابقه
            \App\Notifications\UnRestricted::class, // خروج محرومیت از مسابقه
            \App\Notifications\UserHashtag::class, // هشنگ کردن کاربر
            \App\Notifications\Match\DeadLineOfMatchesSet::class, // مشخص شدن بازه زمانی پایان بازی ها
            \App\Notifications\SetMatchStartTimeByCompetitor::class, // مشخص شدن زمان بازی   توسط حریف
            \App\Notifications\Match\MatchResultProposed::class, // ثبت نتیجه توسط حریف (تایید / رد)
            \App\Notifications\Match\MatchResultAnswered::class, // پاسخ حریف به نتیجه ثبت شده
            \App\Notifications\Match\MatchTimeSet::class, // مشخص شدن زمان نهایی  بازی
            \App\Notifications\User\AuthNotifications::class, //لاگین و لاگ آت کاربر
            \App\Notifications\User\FollowNotifications::class, //لا
            \App\Notifications\User\FollowRequestNotification::class, // درخواست دنبال کردن پروفایل خصوصی
            \App\Notifications\User\LikeDislikeNotifications::class, //لا
            App\Events\UserTaged::class, //لا
            App\Events\PostUserTaged::class, //لا
            CapacityPercentageCompetitionNotification::class, //
            CompetitionChangedNotification::class, //
            \App\Notifications\competition\CompetitionApprovalNotification::class, // نتیجه بررسی مسابقه توسط مدیریت
            CompetitionAnnouncements::class, //
            SetResultCompetitionNotification::class, //
            UserSettingsChangedNotification::class, //
            AwardsNotifications::class, //
            LoseTheMatchNotifications::class, //
            TicketChangedNotification::class, //
            FAQChangedNotification::class, //
            WithdrawRequest::class, //
            SetMatchStartTimeByOwnerNotification::class, //
        ],
        'notificationName' => [
            'مسابقه' => [
                CreateCompetition::class,
                \App\Notifications\competition\CompetitionApprovalNotification::class,
                Restricted::class,
                UnRestricted::class,
                DeadLineOfMatchesSet::class,
                SetMatchStartTimeByCompetitor::class,
                \App\Notifications\Match\MatchResultProposed::class,
                \App\Notifications\Match\MatchResultAnswered::class,
                MatchTimeSet::class,
                CapacityPercentageCompetitionNotification::class,
                CompetitionChangedNotification::class,
                CompetitionAnnouncements::class,
                SetResultCompetitionNotification::class,
                AwardsNotifications::class,
                LoseTheMatchNotifications::class,
                SetMatchStartTimeByOwnerNotification::class,
            ],
            'پروفایل' => [
                NewAnnouncement::class,
                AuthNotifications::class,
                UserSettingsChangedNotification::class,
                TicketChangedNotification::class,
                FAQChangedNotification::class,
            ],
            'مالی' => [
                \App\Notifications\Team\TeamMembershipFinanceNotice::class,
                WithdrawFailed::class,
                WithdrawSuccess::class,
                WithdrawRequest::class,
            ],
            'دیوار' => [
                NewTweetProfile::class,
                NewTweetProfileFlowers::class,
                TweetReply::class,
                \App\Notifications\BlogCommentInteraction::class,
                FollowNotifications::class,
                \App\Notifications\User\FollowRequestNotification::class,
                LikeDislikeNotifications::class,
            ],
            'تگ شدید' => [
                UserHashtag::class,
                UserTaged::class,
                PostUserTaged::class,
            ],
            'دعوت نامه' => [
                InvitedNotifications::class,
                \App\Notifications\Team\TeamMembershipNotice::class,
            ],
            'تیم‌های دنبال‌شده' => [\App\Notifications\Team\TeamFollowerNotice::class],

        ],
    ],
    'admin' => [
        'pagination_limit' => 18,
        'notifications'    => [ // admin notification types
            'Notices' => [
                'title' => 'تایید نظر',
                'class' => \App\Notifications\Admin\Notice::class,
                'view'  => 'admin.layouts.notifications.notice',
            ],
            'Tickets' => [
                'title' => 'تغییر وضیعیت تیکت',
                'class' => TicketChangedNotification::class,
                'view'  => 'admin.layouts.notifications.notice',
            ],
        ],
        //Show Icons in Admin Panel
        'icons' => [
            "icon-flag"                    => "<i class=\"icon-flag\"></i>",
            "icon-phone3"                  => "<i class=\"icon-phone3\"></i>",
            "icon-winner"                  => "<i class=\"icon-winner\"></i>",
            "icon-arr-l-no-d1"             => "<i class=\"icon-arr-l-no-d1\"></i>",
            "icon-online-text"             => "<i class=\"icon-online-text\"></i>",
            "icon-creat-brocket-text"      => "<i class=\"icon-creat-brocket-text\"></i>",
            "icon-3line"                   => "<i class=\"icon-3line\"></i>",
            "icon-phone-fill"              => "<i class=\"icon-phone-fill\"></i>",
            "icon-msg-box"                 => "<i class=\"icon-msg-box\"></i>",
            "icon-chap"                    => "<i class=\"icon-chap\"></i>",
            "icon-andis"                   => "<i class=\"icon-andis\"></i>",
            "icon-atorit"                  => "<i class=\"icon-atorit\"></i>",
            "icon-question-mark-boarder"   => "<i class=\"icon-question-mark-boarder\"></i>",
            "icon-alert-fill"              => "<i class=\"icon-alert-fill\"></i>",
            "icon-infinit"                 => "<i class=\"icon-infinit\"></i>",
            "icon-camera"                  => "<i class=\"icon-camera\"></i>",
            "icon-video-pl"                => "<i class=\"icon-video-pl\"></i>",
            "icon-home2"                   => "<i class=\"icon-home2\"></i>",
            "icon-question-mark"           => "<i class=\"icon-question-mark\"></i>",
            "icon-cup"                     => "<i class=\"icon-cup\"></i>",
            "icon-points"                  => "<i class=\"icon-points\"></i>",
            "icon-arr-right-bold"          => "<i class=\"icon-arr-right-bold\"></i>",
            "icon-cell"                    => "<i class=\"icon-cell\"></i>",
            "icon-arrow-side"              => "<i class=\"icon-arrow-side\"></i>",
            "icon-Building"                => "<i class=\"icon-Building\"></i>",
            "icon-rank-front"              => "<i class=\"icon-rank-front\"></i>",
            "icon-pro"                     => "<i class=\"icon-pro\"></i>",
            "icon-text"                    => "<i class=\"icon-text\"></i>",
            "icon-massage2"                => "<i class=\"icon-massage2\"></i>",
            "icon-paper"                   => "<i class=\"icon-paper\"></i>",
            "icon-blue-tick"               => "<i class=\"icon-blue-tick\"></i>",
            "icon-notification2"           => "<i class=\"icon-notification2\"></i>",
            "icon-analysis_user"           => "<i class=\"icon-analysis_user\"></i>",
            "icon-lamp2"                   => "<i class=\"icon-lamp2\"></i>",
            "icon-xbox-x"                  => "<i class=\"icon-xbox-x\"></i>",
            "icon-ps4-2"                   => "<i class=\"icon-ps4-2\"></i>",
            "icon-xbox-controller"         => "<i class=\"icon-xbox-controller\"></i>",
            "icon-ps4"                     => "<i class=\"icon-ps4\"></i>",
            "icon-xbox360"                 => "<i class=\"icon-xbox360\"></i>",
            "icon-play-station-controller" => "<i class=\"icon-play-station-controller\"></i>",
            "icon-user2"                   => "<i class=\"icon-user2\"></i>",
            "icon-setting3"                => "<i class=\"icon-setting3\"></i>",
            "icon-notif-ringing"           => "<i class=\"icon-notif-ringing\"></i>",
            "icon-crown"                   => "<i class=\"icon-crown\"></i>",
            "icon-three-squares"           => "<i class=\"icon-three-squares\"></i>",
            "icon-ticket"                  => "<i class=\"icon-ticket\"></i>",
            "icon-world"                   => "<i class=\"icon-world\"></i>",
            "icon-star-fill"               => "<i class=\"icon-star-fill\"></i>",
            "icon-reload3"                 => "<i class=\"icon-reload3\"></i>",
            "icon-plus"                    => "<i class=\"icon-plus\"></i>",
            "icon-arr-left-bold"           => "<i class=\"icon-arr-left-bold\"></i>",
            "icon-checkd2"                 => "<i class=\"icon-checkd2\"></i>",
            "icon-facebook"                => "<i class=\"icon-facebook\"></i>",
            "icon-linkedin"                => "<i class=\"icon-linkedin\"></i>",
            "icon-instagram"               => "<i class=\"icon-instagram\"></i>",
            "icon-twitter"                 => "<i class=\"icon-twitter\"></i>",
            "icon-whatsapp"                => "<i class=\"icon-whatsapp\"></i>",
            "icon-telegram"                => "<i class=\"icon-telegram\"></i>",
            "icon-mouse"                   => "<i class=\"icon-mouse\"></i>",
            "icon-ball"                    => "<i class=\"icon-ball\"></i>",
            "icon-mobile"                  => "<i class=\"icon-mobile\"></i>",
            "icon-email"                   => "<i class=\"icon-email\"></i>",
            "icon-user"                    => "<i class=\"icon-user\"></i>",
            "icon-sun"                     => "<i class=\"icon-sun\"></i>",
            "icon-heart"                   => "<i class=\"icon-heart\"></i>",
            "icon-wifi"                    => "<i class=\"icon-wifi\"></i>",
            "icon-search"                  => "<i class=\"icon-search\"></i>",
            "icon-add"                     => "<i class=\"icon-add\"></i>",
            "icon-add-border-circle"       => "<i class=\"icon-add-border-circle\"></i>",
            "icon-add-border-square"       => "<i class=\"icon-add-border-square\"></i>",
            "icon-add-file"                => "<i class=\"icon-add-file\"></i>",
            "icon-add-folder"              => "<i class=\"icon-add-folder\"></i>",
            "icon-add-user"                => "<i class=\"icon-add-user\"></i>",
            "icon-alert"                   => "<i class=\"icon-alert\"></i>",
            "icon-alert-circle"            => "<i class=\"icon-alert-circle\"></i>",
            "icon-alert-tiangle"           => "<i class=\"icon-alert-tiangle\"></i>",
            "icon-alighn-left"             => "<i class=\"icon-alighn-left\"></i>",
            "icon-alighn-right"            => "<i class=\"icon-alighn-right\"></i>",
            "icon-archive-box"             => "<i class=\"icon-archive-box\"></i>",
            "icon-arr-d-no-l2"             => "<i class=\"icon-arr-d-no-l2\"></i>",
            "icon-arr-down-border"         => "<i class=\"icon-arr-down-border\"></i>",
            "icon-arr-down-left-curve"     => "<i class=\"icon-arr-down-left-curve\"></i>",
            "icon-arr-down-right"          => "<i class=\"icon-arr-down-right\"></i>",
            "icon-arr-down-right-curve"    => "<i class=\"icon-arr-down-right-curve\"></i>",
            "icon-arr-d-small"             => "<i class=\"icon-arr-d-small\"></i>",
            "icon-arr-left"                => "<i class=\"icon-arr-left\"></i>",
            "icon-arr-left-border"         => "<i class=\"icon-arr-left-border\"></i>",
            "icon-arr-left-down-curve"     => "<i class=\"icon-arr-left-down-curve\"></i>",
            "icon-arr-left-up-curve"       => "<i class=\"icon-arr-left-up-curve\"></i>",
            "icon-arr-l-no-l"              => "<i class=\"icon-arr-l-no-l\"></i>",
            "icon-arr-l-no-d"              => "<i class=\"icon-arr-l-no-d\"></i>",
            "icon-arr-l-no-l2"             => "<i class=\"icon-arr-l-no-l2\"></i>",
            "icon-arr-l-small"             => "<i class=\"icon-arr-l-small\"></i>",
            "icon-arr-n-l-d-border"        => "<i class=\"icon-arr-n-l-d-border\"></i>",
            "icon-arr-no-l-up"             => "<i class=\"icon-arr-no-l-up\"></i>",
            "icon-arr-no-l-up2"            => "<i class=\"icon-arr-no-l-up2\"></i>",
            "icon-arr-right"               => "<i class=\"icon-arr-right\"></i>",
            "icon-arr-right-border"        => "<i class=\"icon-arr-right-border\"></i>",
            "icon-arr-right-down-curve"    => "<i class=\"icon-arr-right-down-curve\"></i>",
            "icon-arr-right-up-curve"      => "<i class=\"icon-arr-right-up-curve\"></i>",
            "icon-arr-r-no-l2"             => "<i class=\"icon-arr-r-no-l2\"></i>",
            "icon-arr-r-no-r"              => "<i class=\"icon-arr-r-no-r\"></i>",
            "icon-arr-r-small"             => "<i class=\"icon-arr-r-small\"></i>",
            "icon-arr-up"                  => "<i class=\"icon-arr-up\"></i>",
            "icon-arr-up-border"           => "<i class=\"icon-arr-up-border\"></i>",
            "icon-arr-up-left"             => "<i class=\"icon-arr-up-left\"></i>",
            "icon-arr-up-left-curve"       => "<i class=\"icon-arr-up-left-curve\"></i>",
            "icon-arr-up-right"            => "<i class=\"icon-arr-up-right\"></i>",
            "icon-arr-up-right-curve"      => "<i class=\"icon-arr-up-right-curve\"></i>",
            "icon-arr-u-small"             => "<i class=\"icon-arr-u-small\"></i>",
            "icon-at"                      => "<i class=\"icon-at\"></i>",
            "icon-attach"                  => "<i class=\"icon-attach\"></i>",
            "icon-back"                    => "<i class=\"icon-back\"></i>",
            "icon-back-space"              => "<i class=\"icon-back-space\"></i>",
            "icon-back-to-prev-head"       => "<i class=\"icon-back-to-prev-head\"></i>",
            "icon-bag"                     => "<i class=\"icon-bag\"></i>",
            "icon-beat"                    => "<i class=\"icon-beat\"></i>",
            "icon-blank-file"              => "<i class=\"icon-blank-file\"></i>",
            "icon-book"                    => "<i class=\"icon-book\"></i>",
            "icon-bookmark"                => "<i class=\"icon-bookmark\"></i>",
            "icon-book-open"               => "<i class=\"icon-book-open\"></i>",
            "icon-box"                     => "<i class=\"icon-box\"></i>",
            "icon-brench"                  => "<i class=\"icon-brench\"></i>",
            "icon-calendar"                => "<i class=\"icon-calendar\"></i>",
            "icon-call"                    => "<i class=\"icon-call\"></i>",
            "icon-calls_received"          => "<i class=\"icon-calls_received\"></i>",
            "icon-cart-trolley"            => "<i class=\"icon-cart-trolley\"></i>",
            "icon-chart"                   => "<i class=\"icon-chart\"></i>",
            "icon-check"                   => "<i class=\"icon-check\"></i>",
            "icon-check-border"            => "<i class=\"icon-check-border\"></i>",
            "icon-check-border-square"     => "<i class=\"icon-check-border-square\"></i>",
            "icon-clipboard"               => "<i class=\"icon-clipboard\"></i>",
            "icon-clock"                   => "<i class=\"icon-clock\"></i>",
            "icon-close"                   => "<i class=\"icon-close\"></i>",
            "icon-close-circle-border"     => "<i class=\"icon-close-circle-border\"></i>",
            "icon-cloud"                   => "<i class=\"icon-cloud\"></i>",
            "icon-cloud-download"          => "<i class=\"icon-cloud-download\"></i>",
            "icon-cloud-off"               => "<i class=\"icon-cloud-off\"></i>",
            "icon-cloud-upload"            => "<i class=\"icon-cloud-upload\"></i>",
            "icon-copy"                    => "<i class=\"icon-copy\"></i>",
            "icon-dislike"                 => "<i class=\"icon-dislike\"></i>",
            "icon-download-under-border"   => "<i class=\"icon-download-under-border\"></i>",
            "icon-drive"                   => "<i class=\"icon-drive\"></i>",
            "icon-electricity"             => "<i class=\"icon-electricity\"></i>",
            "icon-electricity-off"         => "<i class=\"icon-electricity-off\"></i>",
            "icon-exclamation_mark_border" => "<i class=\"icon-exclamation_mark_border\"></i>",
            "icon-eye"                     => "<i class=\"icon-eye\"></i>",
            "icon-eye-off"                 => "<i class=\"icon-eye-off\"></i>",
            "icon-filter"                  => "<i class=\"icon-filter\"></i>",
            "icon-folder"                  => "<i class=\"icon-folder\"></i>",
            "icon-fork"                    => "<i class=\"icon-fork\"></i>",
            "icon-fork2"                   => "<i class=\"icon-fork2\"></i>",
            "icon-forward"                 => "<i class=\"icon-forward\"></i>",
            "icon-forwarded-calls"         => "<i class=\"icon-forwarded-calls\"></i>",
            "icon-gift"                    => "<i class=\"icon-gift\"></i>",
            "icon-git-head"                => "<i class=\"icon-git-head\"></i>",
            "icon-hashtag"                 => "<i class=\"icon-hashtag\"></i>",
            "icon-hasthg-border"           => "<i class=\"icon-hasthg-border\"></i>",
            "icon-head-phone"              => "<i class=\"icon-head-phone\"></i>",
            "icon-heart1"                  => "<i class=\"icon-heart1\"></i>",
            "icon-help"                    => "<i class=\"icon-help\"></i>",
            "icon-help-arr-t"              => "<i class=\"icon-help-arr-t\"></i>",
            "icon-help-arr-t-r"            => "<i class=\"icon-help-arr-t-r\"></i>",
            "icon-home"                    => "<i class=\"icon-home\"></i>",
            "icon-lamp"                    => "<i class=\"icon-lamp\"></i>",
            "icon-layers"                  => "<i class=\"icon-layers\"></i>",
            "icon-light"                   => "<i class=\"icon-light\"></i>",
            "icon-like"                    => "<i class=\"icon-like\"></i>",
            "icon-link"                    => "<i class=\"icon-link\"></i>",
            "icon-link2"                   => "<i class=\"icon-link2\"></i>",
            "icon-list"                    => "<i class=\"icon-list\"></i>",
            "icon-loading"                 => "<i class=\"icon-loading\"></i>",
            "icon-lock"                    => "<i class=\"icon-lock\"></i>",
            "icon-login"                   => "<i class=\"icon-login\"></i>",
            "icon-logout"                  => "<i class=\"icon-logout\"></i>",
            "icon-mail"                    => "<i class=\"icon-mail\"></i>",
            "icon-map-mark"                => "<i class=\"icon-map-mark\"></i>",
            "icon-map-paper"               => "<i class=\"icon-map-paper\"></i>",
            "icon-medal"                   => "<i class=\"icon-medal\"></i>",
            "icon-message"                 => "<i class=\"icon-message\"></i>",
            "icon-message2"                => "<i class=\"icon-message2\"></i>",
            "icon-message21"               => "<i class=\"icon-message21\"></i>",
            "icon-minimize"                => "<i class=\"icon-minimize\"></i>",
            "icon-minimize-screen"         => "<i class=\"icon-minimize-screen\"></i>",
            "icon-mobile-anten"            => "<i class=\"icon-mobile-anten\"></i>",
            "icon-mobile-charging"         => "<i class=\"icon-mobile-charging\"></i>",
            "icon-mobile-notification"     => "<i class=\"icon-mobile-notification\"></i>",
            "icon-moon"                    => "<i class=\"icon-moon\"></i>",
            "icon-more"                    => "<i class=\"icon-more\"></i>",
            "icon-more2"                   => "<i class=\"icon-more2\"></i>",
            "icon-move"                    => "<i class=\"icon-move\"></i>",
            "icon-music"                   => "<i class=\"icon-music\"></i>",
            "icon-mute-sound"              => "<i class=\"icon-mute-sound\"></i>",
            "icon-not-blank-file"          => "<i class=\"icon-not-blank-file\"></i>",
            "icon-notification"            => "<i class=\"icon-notification\"></i>",
            "icon-not-shield"              => "<i class=\"icon-not-shield\"></i>",
            "icon-off"                     => "<i class=\"icon-off\"></i>",
            "icon-order-list"              => "<i class=\"icon-order-list\"></i>",
            "icon-pen"                     => "<i class=\"icon-pen\"></i>",
            "icon-pen-border-square"       => "<i class=\"icon-pen-border-square\"></i>",
            "icon-pen-under-border"        => "<i class=\"icon-pen-under-border\"></i>",
            "icon-percent"                 => "<i class=\"icon-percent\"></i>",
            "icon-phone"                   => "<i class=\"icon-phone\"></i>",
            "icon-picture"                 => "<i class=\"icon-picture\"></i>",
            "icon-play1"                   => "<i class=\"icon-play1\"></i>",
            "icon-play-border"             => "<i class=\"icon-play-border\"></i>",
            "icon-question-mark-border"    => "<i class=\"icon-question-mark-border\"></i>",
            "icon-reject-call"             => "<i class=\"icon-reject-call\"></i>",
            "icon-reload"                  => "<i class=\"icon-reload\"></i>",
            "icon-reload2"                 => "<i class=\"icon-reload2\"></i>",
            "icon-remove"                  => "<i class=\"icon-remove\"></i>",
            "icon-remove-circle"           => "<i class=\"icon-remove-circle\"></i>",
            "icon-remove-file"             => "<i class=\"icon-remove-file\"></i>",
            "icon-remove-folder"           => "<i class=\"icon-remove-folder\"></i>",
            "icon-remove-square"           => "<i class=\"icon-remove-square\"></i>",
            "icon-remove-user"             => "<i class=\"icon-remove-user\"></i>",
            "icon-ringing"                 => "<i class=\"icon-ringing\"></i>",
            "icon-save"                    => "<i class=\"icon-save\"></i>",
            "icon-screen-shot"             => "<i class=\"icon-screen-shot\"></i>",
            "icon-sell-phone"              => "<i class=\"icon-sell-phone\"></i>",
            "icon-setting"                 => "<i class=\"icon-setting\"></i>",
            "icon-setting2"                => "<i class=\"icon-setting2\"></i>",
            "icon-share"                   => "<i class=\"icon-share\"></i>",
            "icon-share-screen"            => "<i class=\"icon-share-screen\"></i>",
            "icon-shield"                  => "<i class=\"icon-shield\"></i>",
            "icon-sibel-shooting"          => "<i class=\"icon-sibel-shooting\"></i>",
            "icon-sound"                   => "<i class=\"icon-sound\"></i>",
            "icon-star"                    => "<i class=\"icon-star\"></i>",
            "icon-stock-down"              => "<i class=\"icon-stock-down\"></i>",
            "icon-stock-up"                => "<i class=\"icon-stock-up\"></i>",
            "icon-support"                 => "<i class=\"icon-support\"></i>",
            "icon-tag"                     => "<i class=\"icon-tag\"></i>",
            "icon-target"                  => "<i class=\"icon-target\"></i>",
            "icon-trash"                   => "<i class=\"icon-trash\"></i>",
            "icon-triangle"                => "<i class=\"icon-triangle\"></i>",
            "icon-truck"                   => "<i class=\"icon-truck\"></i>",
            "icon-twitter1"                => "<i class=\"icon-twitter1\"></i>",
            "icon-two-arr"                 => "<i class=\"icon-two-arr\"></i>",
            "icon-umbrella"                => "<i class=\"icon-umbrella\"></i>",
            "icon-Union-1"                 => "<i class=\"icon-Union-1\"></i>",
            "icon-unlock"                  => "<i class=\"icon-unlock\"></i>",
            "icon-upload"                  => "<i class=\"icon-upload\"></i>",
            "icon-upload2"                 => "<i class=\"icon-upload2\"></i>",
            "icon-user1"                   => "<i class=\"icon-user1\"></i>",
            "icon-user-submited"           => "<i class=\"icon-user-submited\"></i>",
            "icon-vertical-rectangle"      => "<i class=\"icon-vertical-rectangle\"></i>",
            "icon-video"                   => "<i class=\"icon-video\"></i>",
            "icon-wifi1"                   => "<i class=\"icon-wifi1\"></i>",
            "icon-wifi-on"                 => "<i class=\"icon-wifi-on\"></i>",
            "icon-windows"                 => "<i class=\"icon-windows\"></i>",
            "icon-zoom"                    => "<i class=\"icon-zoom\"></i>",
            "icon-zoom-out"                => "<i class=\"icon-zoom-out\"></i>",
        ],
    ],


    //وضعیت شرکت کننده در مسابقه
    'participantStatuses' => [
        'محروم شده',
        'در انتظار ...',
        'در حال بازی ...',
        'بازی ندارد',
        'انصراف  از بازی',
    ],



    // وضعیت مسابقات
    'competitionStatuses' => [
        1 => [
            'status_id' => 1,
            'name'      => 'در حال عضوگیری',
        ],
        2 => [
            'status_id' => 2,
            'name'      => 'زنگ تفریح',
        ],
        3 => [
            'status_id' => 3,
            'name'      => 'در حال اجرا',
        ],
        4 => [
            'status_id' => 4,
            'name'      => 'تمام شده',
        ],
        5 => [
            'status_id' => 5,
            'name'      => 'لغو شده',
        ],
        6 => [
            'status_id' => 6,
            'name'      => 'پیش نویس ',
        ],
    ],

    //وضعیت مدارک ارسال شده
    'identifyStatuses' => [
        0 => 'بررسی نشده',
        1 => 'تایید شده',
        2 => 'رد شده',
    ],

    // وضعیت تیکت ها
    'ticketStatuses' => [
        1 => 'در انتظار پاسخ',
        2 => 'پاسخ داده شده',
        3 => 'در حال بررسی',
        4 => 'بسته شده',
    ],
    // انواع لاگ های بازی
    'competitionLog' => [
        0 => 'شروع بازی ',
        1 => 'تغییرات براکت ( شافل )',
        2 => 'نتایج مسابقه ',
        3 => 'اتمام بازی',
        4 => 'لغو بازی',
    ],
    // انواع لاگ های بازی
    'userLog' => [
        0 => 'نام نمایشی ',
        1 => 'شماره تماس',
    ],
    // وضعیت های پرداخت
    /*'paymentStatuses' => [
        0 => [
            'status_id' => 0,
            'name'      => 'پرداخت ناموفق',
        ],
        1 => [
            'status_id' => 1,
            'name'      => 'در انتظار پرداخت',
        ],
        2 => [
            'status_id' => 2,
            'name'      => 'پرداخت شده',
        ],
        3 => [
            'status_id' => 3,
            'name'      => 'بازگشت داده شده ',
        ],
    ],*/

    'identityKeys' => [
        'nationalCard'  => 'کارت ملی',
        'selfiePicture' => 'تصویر سلفی',
        'clubPicture'   => 'تصویر کلوب',
        'clubPermit'    => 'مجوز کلوب',
        'clubZipcode'   => 'تاییدیه کد پستی باشگاه',
    ],

    'cached' => false, // Dont Touch

    'theme' => [], //Theme Options

    // Frontend Options
    'faq' => [
        'pagination_limit' => 8,
    ],

    //Dynamic ShortCodes Initialize in App Service Provider
    'shortcodes' => [
        'about-head'   => null,
        'about-awards' => null,
        'about-team'   => null,
    ],

    // Development Options
    'events_enabled' => (bool)env('ENABLE_EVENTS', true),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. We have gone
    | ahead and set this to a sensible default for you out of the box.
    |
    */

    'timezone' => 'Asia/Tehran',

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by the translation service provider. You are free to set this value
    | to any of the locales which will be supported by the application.
    |
    */

    'locale' => 'fa',

    /*
    |--------------------------------------------------------------------------
    | Application Fallback Locale
    |--------------------------------------------------------------------------
    |
    | The fallback locale determines the locale to use when the current one
    | is not available. You may change the value to correspond to any of
    | the language folders that are provided through your application.
    |
    */

    'fallback_locale' => 'en',

    /*
    |--------------------------------------------------------------------------
    | Faker Locale
    |--------------------------------------------------------------------------
    |
    | This locale will be used by the Faker PHP library when generating fake
    | data for your database seeds. For example, this will be used to get
    | localized telephone numbers, street address information and more.
    |
    */

    'faker_locale' => 'en_US',

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is used by the Illuminate encrypter service and should be set
    | to a random, 32 character string, otherwise these encrypted strings
    | will not be safe. Please do this before deploying an application!
    |
    */

    'key' => env('APP_KEY'),

    'cipher' => 'AES-256-CBC',

    /*
    |--------------------------------------------------------------------------
    | Autoloaded Service Providers
    |--------------------------------------------------------------------------
    |
    | The service providers listed here will be automatically loaded on the
    | request to your application. Feel free to add your own services to
    | this array to grant expanded functionality to your applications.
    |
    */

    'providers' => [
        /*
         * Laravel Framework Service Providers...
         */
        Illuminate\Auth\AuthServiceProvider::class,
        Illuminate\Broadcasting\BroadcastServiceProvider::class,
        Illuminate\Bus\BusServiceProvider::class,
        Illuminate\Cache\CacheServiceProvider::class,
        Illuminate\Foundation\Providers\ConsoleSupportServiceProvider::class,
        Illuminate\Cookie\CookieServiceProvider::class,
        Illuminate\Database\DatabaseServiceProvider::class,
        Illuminate\Encryption\EncryptionServiceProvider::class,
        Illuminate\Filesystem\FilesystemServiceProvider::class,
        Illuminate\Foundation\Providers\FoundationServiceProvider::class,
        Illuminate\Hashing\HashServiceProvider::class,
        Illuminate\Mail\MailServiceProvider::class,
        Illuminate\Notifications\NotificationServiceProvider::class,
        Illuminate\Pagination\PaginationServiceProvider::class,
        Illuminate\Pipeline\PipelineServiceProvider::class,
        Illuminate\Queue\QueueServiceProvider::class,
        Illuminate\Redis\RedisServiceProvider::class,
        Illuminate\Auth\Passwords\PasswordResetServiceProvider::class,
        Illuminate\Session\SessionServiceProvider::class,
        Illuminate\Translation\TranslationServiceProvider::class,
        Illuminate\Validation\ValidationServiceProvider::class,
        Illuminate\View\ViewServiceProvider::class,
        /*
         * Package Service Providers...
         */
        /*
         * Application Service Providers...
         */
        App\Providers\AppServiceProvider::class,
        App\Providers\AuthServiceProvider::class,
        App\Providers\BroadcastServiceProvider::class,
        App\Providers\EventServiceProvider::class,
        App\Providers\RouteServiceProvider::class,
        Shetabit\Payment\Provider\PaymentServiceProvider::class,
        SocialiteProviders\Manager\ServiceProvider::class,
        Kavenegar\Laravel\ServiceProvider::class,
        App\Providers\AgentServiceProvider::class,
        App\Providers\CompetitionServiceProvider::class,
        App\Providers\CustomCommandServiceProvider::class,
        App\Providers\ViewComposerServiceProvider::class,
        App\Providers\UserReportServiceProvider::class,

        Spatie\Permission\PermissionServiceProvider::class,


    ],

    /*
    |--------------------------------------------------------------------------
    | Class Aliases
    |--------------------------------------------------------------------------
    |
    | This array of class aliases will be registered when this application
    | is started. However, feel free to register as many as you wish as
    | the aliases are "lazy" loaded so they don't hinder performance.
    |
    */

    'aliases' => [
        'App'          => Illuminate\Support\Facades\App::class,
        'Arr'          => Illuminate\Support\Arr::class,
        'Artisan'      => Illuminate\Support\Facades\Artisan::class,
        'Auth'         => Illuminate\Support\Facades\Auth::class,
        'Blade'        => Illuminate\Support\Facades\Blade::class,
        'Broadcast'    => Illuminate\Support\Facades\Broadcast::class,
        'Bus'          => Illuminate\Support\Facades\Bus::class,
        'Cache'        => Illuminate\Support\Facades\Cache::class,
        'Config'       => Illuminate\Support\Facades\Config::class,
        'Cookie'       => Illuminate\Support\Facades\Cookie::class,
        'Crypt'        => Illuminate\Support\Facades\Crypt::class,
        'Date'         => Illuminate\Support\Facades\Date::class,
        'DB'           => Illuminate\Support\Facades\DB::class,
        'Eloquent'     => Illuminate\Database\Eloquent\Model::class,
        'Event'        => Illuminate\Support\Facades\Event::class,
        'File'         => Illuminate\Support\Facades\File::class,
        'Gate'         => Illuminate\Support\Facades\Gate::class,
        'Hash'         => Illuminate\Support\Facades\Hash::class,
        'Http'         => Illuminate\Support\Facades\Http::class,
        'Lang'         => Illuminate\Support\Facades\Lang::class,
        'Log'          => Illuminate\Support\Facades\Log::class,
        'Mail'         => Illuminate\Support\Facades\Mail::class,
        'Notification' => Illuminate\Support\Facades\Notification::class,
        'Password'     => Illuminate\Support\Facades\Password::class,
        'Queue'        => Illuminate\Support\Facades\Queue::class,
        'Redirect'     => Illuminate\Support\Facades\Redirect::class,
        // 'Redis' => Illuminate\Support\Facades\Redis::class,
        'Request'   => Illuminate\Support\Facades\Request::class,
        'Response'  => Illuminate\Support\Facades\Response::class,
        'Route'     => Illuminate\Support\Facades\Route::class,
        'Schema'    => Illuminate\Support\Facades\Schema::class,
        'Session'   => Illuminate\Support\Facades\Session::class,
        'Storage'   => Illuminate\Support\Facades\Storage::class,
        'Str'       => Illuminate\Support\Str::class,
        'URL'       => Illuminate\Support\Facades\URL::class,
        'Validator' => Illuminate\Support\Facades\Validator::class,
        'View'      => Illuminate\Support\Facades\View::class,
        'Payment'   => Shetabit\Payment\Facade\Payment::class,
        'Socialite' => Laravel\Socialite\Facades\Socialite::class,
        'Kavenegar' => Kavenegar\Laravel\Facade::class,
    ],
];

<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines contain the default error messages used by
    | the validator class. Some of these rules have multiple versions such
    | as the size rules. Feel free to tweak each of these messages here.
    |
    */
    "accepted"   => ":attribute باید پذیرفته شده باشد.",
    "active_url" => "آدرس :attribute معتبر نیست",
    "after"      => ":attribute باید تاریخی بعد از :date باشد.",
    "alpha"      => ":attribute باید شامل حروف الفبا باشد.",
    "alpha_dash" => ":attribute باید شامل حروف الفبا و عدد و خظ تیره(-) باشد.",
    "alpha_num"  => ":attribute باید شامل حروف الفبا و عدد باشد.",
    "array"      => ":attribute باید شامل آرایه باشد.",
    "before"     => ":attribute باید تاریخی قبل از :date باشد.",
    "between"    => [
        "numeric" => ":attribute باید بین :min و :max باشد.",
        "file"    => ":attribute باید بین :min و :max کیلوبایت باشد.",
        "string"  => ":attribute باید بین :min و :max کاراکتر باشد.",
        "array"   => ":attribute باید بین :min و :max آیتم باشد.",
    ],
    "boolean"        => "مقدار :attribute باید درست یا نادرست باشد.",
    "confirmed"      => ":attribute با تاییدیه مطابقت ندارد.",
    "date"           => ":attribute یک تاریخ معتبر نیست.",
    "date_format"    => ":attribute با الگوی :format مطاقبت ندارد.",
    "different"      => ":attribute و :other باید متفاوت باشند.",
    "digits"         => ":attribute باید :digits رقم باشد.",
    "digits_between" => ":attribute باید بین :min و :max رقم باشد.",
    "email"          => "فرمت :attribute معتبر نیست.",
    "exists"         => ":attribute انتخاب شده، معتبر نیست.",
    "dimensions" => "ابعاد تصویر :attribute معتبر نیست.",
    "uploaded" => "بارگذاری :attribute ناموفق بود.",
    "file" => ":attribute باید فایل معتبر باشد.",
    "string" => ":attribute باید متن باشد.",
    "image"          => ":attribute باید تصویر باشد.",
    "in"             => ":attribute انتخاب شده، معتبر نیست.",
    "integer"        => ":attribute باید نوع داده ای عددی (integer) باشد.",
    "ip"             => ":attribute باید IP آدرس معتبر باشد.",
    "max"            => [
        "numeric" => ":attribute نباید بزرگتر از :max باشد.",
        "file"    => ":attribute نباید بزرگتر از :max کیلوبایت باشد.",
        "string"  => ":attribute نباید بیشتر از :max کاراکتر باشد.",
        "array"   => ":attribute نباید بیشتر از :max آیتم باشد.",
    ],
    "mimes" => ":attribute باید یکی از فرمت های :values باشد.",
    "min"   => [
        "numeric" => ":attribute نباید کوچکتر از :min باشد.",
        "file"    => ":attribute نباید کوچکتر از :min کیلوبایت باشد.",
        "string"  => ":attribute نباید کمتر از :min کاراکتر باشد.",
        "array"   => ":attribute نباید کمتر از :min آیتم باشد.",
    ],
    "not_in"               => ":attribute انتخاب شده، معتبر نیست.",
    "numeric"              => ":attribute باید شامل عدد باشد.",
    "regex"                => ":attribute یک فرمت معتبر نیست",
    "required"             => "فیلد :attribute الزامی است",
    "required_if"          => "فیلد :attribute هنگامی که :other برابر با :value است، الزامیست.",
    "required_with"        => ":attribute الزامی است زمانی که :values موجود است.",
    "required_with_all"    => ":attribute الزامی است زمانی که :values موجود است.",
    "required_without"     => ":attribute الزامی است زمانی که :values موجود نیست.",
    "required_without_all" => ":attribute الزامی است زمانی که :values موجود نیست.",
    "same"                 => ":attribute و :other باید مانند هم باشند.",
    "size"                 => [
        "numeric" => ":attribute باید برابر با :size باشد.",
        "file"    => ":attribute باید برابر با :size کیلوبایت باشد.",
        "string"  => ":attribute باید برابر با :size کاراکتر باشد.",
        "array"   => ":attribute باسد شامل :size آیتم باشد.",
    ],
    "timezone"               => "منطقه زمانی :attribute معتبر نیست.",
    "unique"                 => ":attribute قبلا انتخاب شده است.",
    "url"                    => "فرمت آدرس :attribute اشتباه است.",
    'jdate'                  => ':attribute تاریخ شمسی معتبر نمی باشد.',
    'jdate_equal'            => ':attribute تاریخ شمسی برابر :fa-date نمی باشد.',
    'jdate_not_equal'        => ':attribute تاریخ شمسی نامساوی :fa-date نمی باشد.',
    'jdatetime'              => ':attribute تاریخ و زمان شمسی معتبر نمی باشد.',
    'jdatetime_equal'        => ':attribute تاریخ و زمان شمسی مساوی :fa-date نمی باشد.',
    'jdatetime_not_equal'    => ':attribute تاریخ و زمان شمسی نامساوی :fa-date نمی باشد.',
    'jdate_after'            => ':attribute تاریخ شمسی باید بعد از :fa-date باشد.',
    'jdate_after_equal'      => ':attribute تاریخ شمسی باید بعد یا برابر از :fa-date باشد.',
    'jdatetime_after'        => ':attribute تاریخ و زمان شمسی باید بعد از :fa-date باشد.',
    'jdatetime_after_equal'  => ':attribute تاریخ و زمان شمسی باید بعد یا برابر از :fa-date باشد.',
    'jdate_before'           => ':attribute تاریخ شمسی باید قبل از :fa-date باشد.',
    'jdate_before_equal'     => ':attribute تاریخ شمسی باید قبل یا برابر از :fa-date باشد.',
    'jdatetime_before'       => ':attribute تاریخ و زمان شمسی باید قبل از :fa-date باشد.',
    'jdatetime_before_equal' => ':attribute تاریخ و زمان شمسی باید قبل یا برابر از :fa-date باشد.',
    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Here you may specify custom validation messages for attributes using the
    | convention "attribute.rule" to name the lines. This makes it quick to
    | specify a specific custom language line for a given attribute rule.
    |
    */

    'custom' => [
        "no_numbers"          => "شماره تلفن وارد شده صحیح نمیباشد",
        "category_validation" => "دسته بندی یافت نشد",
        "user_not_found"      => "کاربر مورد نظر یافت نشد",
        'otp.*'               => "کد تایید معتبر نمیباشد",

    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | The following language lines are used to swap attribute place-holders
    | with something more reader friendly such as E-Mail Address instead
    | of "email". This simply helps us make messages a little cleaner.
    |
    */

    'attributes' => [
        "name"                  => "نام",
        "cart_number"              => "شماره کارت بانکی",
        "code_melli"              => "کد ملی",
        "username"              => "نام کاربری",
        "email"                 => "پست الکترونیکی",
        "first_name"            => "نام",
        "last_name"             => "نام خانوادگی",
        "password"              => "رمز عبور",
        "password_confirmation" => "تاییدیه ی رمز عبور",
        "city"                  => "شهر",
        "country"               => "کشور",
        "province"              => "استان",
        "address"               => "نشانی",
        "phone"                 => "تلفن همراه",
        "mobile"                => "تلفن همراه",
        "age"                   => "سن",
        "sex"                   => "جنسیت",
        "gender"                => "جنسیت",
        "day"                   => "روز",
        "month"                 => "ماه",
        "year"                  => "سال",
        "hour"                  => "ساعت",
        "minute"                => "دقیقه",
        "second"                => "ثانیه",
        "title"                 => "عنوان",
        "text"                  => "متن",
        "content"               => "محتوا",
        "description"           => "توضیحات",
        "excerpt"               => "گلچین کردن",
        "date"                  => "تاریخ",
        "time"                  => "زمان",
        "available"             => "موجود",
        "size"                  => "اندازه",
        "fname"                 => "نام",
        "lname"                 => "نام خانوادگی",
        'start_date'            => 'تاریخ شروع',
        'expire_datetime'       => 'تاریخ انقضا',
        'from'            => 'تاریخ شروع',
        'to'       => 'تاریخ انقضا',
        'slug'                  => 'نامک',
        'unique_id'             => 'لینک',
        'otp'                   => 'کد تایید',
        'weCan.*'               => "در آتوریت میتوانیم",
        'sliders.*.*.picture'   => "تصویر اسلاید",
        'sliders.*.*.title'     => "عنوان اسلاید",
        'department_id'         => "دپارتمان",
        'competition_id'        => "مسابقه",
        'subject'               => "موضوع",
        'attachments'           => "ضمیمه",
        'attachments.*'         => "فایل ضمیمه",
        'message'               => 'پیام',
        'amount'                => 'مقدار',
        'bank_name'             => 'نام بانک',
        'bank_account'          => 'شماره حساب',
        'bank_iban'             => 'شماره شبا',
        'nationalCard'          => 'کارت ملی',
        'selfiePicture'         => 'تصویر سلفی',
        'clubPicture'           => 'تصویر باشگاه',
        'clubZipCode'           => 'تاییدیه کد پستی باشگاه',
        'clubPermit'            => 'مجوز باشگاه',
        'game_id'               => 'بازی',
        'game_type'             => 'نوع بازی',
        'platforms'             => 'پلتفرم ها',
        'platforms.*'           => 'پلتفرم',
        'capacity'              => 'ظرفیت',
        'entry_price'           => 'هزینه ورودی',
        'awards'                => 'جوایز',
        'awards.*'              => 'جایزه',
        'rules'                 => 'قوانین',
        'invite_to'             => 'کاربر/تیم',
        'is_presence'           => 'وضعیت حضوری',
        'winner'                => 'برنده',
        'report-title'          => 'عنوان گزارش',
        'report-description'    => 'توضیحات گزارش',
        'orderable_id'          => 'شناسه محصول',
        'orderable_type'        => 'نوع محصول',
        'quota'                 => 'سهمیه',
        'chances'               => 'سهمیه',
        'retries'               => 'سهمیه',
        'reason'                => 'دلیل',
    ],
];

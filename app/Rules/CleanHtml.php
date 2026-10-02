<?php

namespace App\Rules;

use HTMLPurifier;
use HTMLPurifier_Config;
use Illuminate\Contracts\Validation\Rule;

class CleanHtml implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    public function passes($attribute, $value)
    {
        // تنظیمات HTMLPurifier
        $config = HTMLPurifier_Config::createDefault();
        $config->set('HTML.Allowed', 'p,b,i,strong,em,a[href|target|rel],ul,ol,li'); // اضافه کردن rel به لیست ویژگی‌های مجاز
        $config->set('Attr.AllowedFrameTargets', ['_blank']); // اجازه دادن به target="_blank"

        $purifier = new HTMLPurifier($config);

        $cleaned = $purifier->purify($value);

        request()->merge([$attribute => $cleaned]);

        return true;
    }

    public function message()
    {
        return 'ورودی حاوی کدهای غیرمجاز است.';
    }

}

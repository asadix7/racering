<?php

namespace App\Traits;

use App\Models\User;
use App\Models\WalletTransaction;
use Exception;
use HTMLPurifier;
use HTMLPurifier_Config;
use Illuminate\Support\Facades\Log;

trait CleanHtml
{

    public function cleanHtmlText($string ){

        $config = HTMLPurifier_Config::createDefault();
        $config->set('HTML.Allowed', 'p,b,i,strong,em,a[href|target|rel],ul,ol,li'); // اضافه کردن rel به لیست ویژگی‌های مجاز
        $config->set('Attr.AllowedFrameTargets', ['_blank']); // اجازه دادن به target="_blank"


        $purifier = new HTMLPurifier($config);

        return $purifier->purify($string);

    }
}

<?php

namespace App\Enums;

use App\Models\Competition\Competition;

class OrderTypes
{
    public const wallet  = 'خرید اعتبار';
    public const Competitions = 'شرکت در مسابقات';
    public const Event = 'شرکت در رویداد';
    public const Product                    = 'خرید محصول';
    public const Plan            = 'خرید اشتراک';
    public const User      = 'درخواست کاربر';

    public const GIFT      = 'هدیه شارژ';


}

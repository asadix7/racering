<?php

namespace App\Models\Enums;

class CompetitionStatus
{
    public const SIGNING_UP  = 1;
    public const BREAK_TIME  = 2;
    public const IN_PROGRESS = 3;
    public const FINISHED    = 4;

    public const CANCELED = 5;
    public const DRAFT    = 6;

    public static function getStatusName(int $status): string
    {
        switch ($status) {
            case self::SIGNING_UP:
                return 'در حال عضوگیری';
            case self::IN_PROGRESS:
                return 'در حال اجرا';
            case self::BREAK_TIME:
                return 'زنگ تفریح';
            case self::FINISHED:
                return 'تمام شده';
            case self::CANCELED:
                return 'لغو شده';
            case self::DRAFT:
                return 'پیش نویس ';
            default:
                return 'وضعیت نامعتبر';
        }
    }
}

<?php

namespace App\Models\Enums;

class ParticipantStatus
{
    public const AWAITING    = 1;
    public const IN_PROGRESS = 2;
    public const FINISHED    = 3;
    public const CANCELED    = 4;


    public static function getStatusName(int $status): string
    {
        switch ($status) {
            case self::AWAITING:
                return 'در انتظار';
            case self::IN_PROGRESS:
                return 'در حال اجرا';
            case self::FINISHED:
                return 'تمام شده';
            case self::CANCELED:
                return 'لغو شده';
            default:
                return 'وضعیت نامعتبر';
        }
    }
}

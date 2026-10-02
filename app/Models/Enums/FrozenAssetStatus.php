<?php

namespace App\Models\Enums;

class FrozenAssetStatus
{
    public const FAILED                        = 0;
    public const PENDING                       = 1;
    public const COMFIRTM                      = 2;
    public const REFUNDED                      = 3;
    public const COMPETITION_PARTICIPANT_SHARE = 4;

    public static function getStatusName($statusId): string
    {
        $statuses = [
            self::FAILED                        => 'رد شده',
            self::PENDING                       => 'در حال بررسی',
            self::COMFIRTM                      => 'تایید شده',
            self::REFUNDED                      => 'لغو شده وبازگشت شده',
            self::COMPETITION_PARTICIPANT_SHARE => 'سهم شمااز شرکنندگان مسابقه',
        ];

        return $statuses[$statusId] ?? 'وضعیت نامعتبر';
    }
}

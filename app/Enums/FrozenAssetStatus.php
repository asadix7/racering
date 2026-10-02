<?php

namespace App\Enums;

class FrozenAssetStatus
{
    public const FAILED                        = 0;
    public const PENDING                       = 1;
    public const COMFIRTM                      = 2;
    public const REFUNDED                      = 3;

    public static function getStatusName($statusId): string
    {
        $statuses = [
            self::FAILED                        => 'رد شده',
            self::PENDING                       => 'در حال بررسی',
            self::COMFIRTM                      => 'تایید شده',
            self::REFUNDED                      => 'لغو شده وبازگشت شده',
        ];
        return $statuses[$statusId] ?? 'وضعیت نامعتبر';
    }

    public static function getAll(): array
    {
        return [
            self::FAILED                        => 'رد شده',
            self::PENDING                       => 'در حال بررسی',
            self::COMFIRTM                      => 'تایید شده',
            self::REFUNDED                      => 'لغو شده وبازگشت شده',
        ];
    }



}

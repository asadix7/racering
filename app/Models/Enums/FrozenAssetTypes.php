<?php

namespace App\Models\Enums;

class FrozenAssetTypes
{
    public const AS_AWARD            = "as_award";
    public const CANCELLATION_PRICE  = "cancellation_price";
    public const AS_ENTER            = "as_enter";
    public const WITHDRAW_REQUEST    = "withdraw_request";
    public const PROFILE_COMPETITION = "Profit_competition";
    public static function getTypeName(int $status): string
    {
        switch ($status) {
            case self::AS_AWARD:
                return 'مبلغ جایزه بلوکه شده';
            case self::CANCELLATION_PRICE:
                return 'مبلغ کنسل کردن مسابقه بلوکه شده';
            case self::AS_ENTER:
                return 'ورودی';
            case self::WITHDRAW_REQUEST:
                return 'درخواست برداشت';
            case self::PROFILE_COMPETITION:
                return 'سهم شمااز شرکنندگان مسابقه';
            default:
                return 'وضعیت نامعتبر';
        }
    }
}

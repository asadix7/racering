<?php

namespace App\Enums;

class FrozenAssetTypes
{
    public const AS_AWARD            = "as_award";
    public const CANCELLATION_PRICE  = "cancellation_price";
    public const AS_ENTER            = "as_enter";
    public const WITHDRAW_REQUEST    = "withdraw_request";
    public const PROFILE_COMPETITION = "Profit_competition";
    public const DISCOUNT    = "discount";
    public const ADMINBLOCK    = "adminBlock";


    public static function getTypeName(string $status): string
    {
        switch ($status) {
            case self::AS_AWARD:
                return 'مبلغ جایزه بلوکه شده';
            case self::CANCELLATION_PRICE:
                return 'مبلغ کنسل کردن مسابقه بلوکه شده';
            case self::AS_ENTER:
                return 'ورودی مسابقه';
            case self::WITHDRAW_REQUEST:
                return 'درخواست برداشت';
            case self::PROFILE_COMPETITION:
                return 'سهم شمااز شرکنندگان مسابقه';
            case self::DISCOUNT:
                return 'بلاک شده بخاطر  ساخت کد تخفیف شرکت در مسابقه';
            case self::ADMINBLOCK:
                return 'توسط ادمین مسدود شده ';
            default:
                return 'وضعیت نامعتبر';
        }
    }

    public static function all()
    {
        return  [
                 self::AS_AWARD => self::getTypeName(self::AS_AWARD),
                 self::CANCELLATION_PRICE => self::getTypeName(self::CANCELLATION_PRICE),
                 self::WITHDRAW_REQUEST => self::getTypeName(self::WITHDRAW_REQUEST),
                 self::PROFILE_COMPETITION => self::getTypeName(self::PROFILE_COMPETITION),
                 self::DISCOUNT => self::getTypeName(self::DISCOUNT),
                 self::ADMINBLOCK => self::getTypeName(self::ADMINBLOCK),
        ];
    }




}

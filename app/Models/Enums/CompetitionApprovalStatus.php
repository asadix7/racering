<?php

namespace App\Models\Enums;

class CompetitionApprovalStatus
{
    public const PENDING  = 0;
    public const APPROVED = 1;
    public const REJECTED = 2;

    public static function label(?int $status): string
    {
        switch ($status) {
            case self::PENDING:
                return 'در انتظار بررسی';
            case self::APPROVED:
                return 'تایید و منتشر شده';
            case self::REJECTED:
                return 'رد شده';
            default:
                return 'نامشخص';
        }
    }

    public static function all(): array
    {
        return [
            self::PENDING  => self::label(self::PENDING),
            self::APPROVED => self::label(self::APPROVED),
            self::REJECTED => self::label(self::REJECTED),
        ];
    }
}

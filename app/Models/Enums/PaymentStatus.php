<?php

namespace App\Models\Enums;

class PaymentStatus
{
    public const FAILED    = 0;
    public const PENDING   = 1;
    public const COMPLETED = 2;
    public const REFUNDED  = 3;

    public static function getStatusName($statusId): string
    {
        $statuses = [
            self::FAILED    => 'پرداخت ناموفق',
            self::PENDING   => 'در انتظار پرداخت',
            self::COMPLETED => 'پرداخت شده',
            self::REFUNDED  => 'بازگشت داده شده',
        ];

        return $statuses[$statusId] ?? 'وضعیت نامعتبر';
    }
}

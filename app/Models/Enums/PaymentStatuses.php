<?php

namespace App\Models\Enums;

enum PaymentStatuses: int
{
    case FAILED  = 0;
    case PENDING  = 1;
    case CONFIRMED  = 2;
    case PAIED    = 3;


    public function label(): string
    {
        return match ($this) {
            self::FAILED   => 'پرداخت ناموفق',
            self::PENDING  => 'در انتظار پرداخت',
            self::CONFIRMED => 'پرداخت شده',
            self::PAIED  => 'بازگشت داده شده',
        };
    }

    public static function getStatusName(int $statusId): string
    {
        return match ($statusId) {
            self::FAILED->value    => self::FAILED->label(),
            self::PENDING->value   => self::PENDING->label(),
            self::CONFIRMED->value => self::CONFIRMED->label(),
            self::PAIED->value   => self::PAIED->label(),
            default                    => 'وضعیت نامعتبر',
        };
    }

    public static function all(): array
    {
        return array_map(fn ($status) => $status->label(), self::cases());
    }


}

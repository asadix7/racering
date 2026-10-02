<?php

namespace App\Enums;

enum PaymentStatuses: int
{
    case FAILED  = 0;

    case PENDING  = 1;
    case CONFIRMED  = 2;
    case REFUNDED    = 3;


    public function label(): string
    {
        return match ($this) {
            self::FAILED   => 'پرداخت ناموفق',
            self::PENDING  => 'در انتظار پرداخت',
            self::CONFIRMED => 'پرداخت شده',
            self::REFUNDED  => 'بازگشت داده شده',
        };
    }

    public static function getStatusName(int $statusId): string
    {
        return match ($statusId) {
            self::FAILED->value    => self::FAILED->label(),
            self::PENDING->value   => self::PENDING->label(),
            self::CONFIRMED->value => self::CONFIRMED->label(),
            self::REFUNDED->value   => self::REFUNDED->label(),
            default                    => 'وضعیت نامعتبر',
        };
    }

    public static function all(): array
    {
        return array_map(fn ($status) => $status->label(), self::cases());
    }

    public function icon(): string
    {
        return match($this) {
            self::PENDING => '🕒',
            self::CONFIRMED => '✅',
            self::FAILED => '❌',
            self::REFUNDED => '💸',
        };
    }


}

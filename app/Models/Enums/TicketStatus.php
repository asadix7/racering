<?php

namespace App\Models\Enums;

enum TicketStatus: int
{
    case WAITING = 1;
    case ANSWER  = 2;

    case PENDING         = 3;
    case BASKET_COMPLETE = 4;

    public function label(): string
    {
        return match ($this) {
            self::WAITING         => 'در انتظار پاسخ',
            self::ANSWER          => 'پاسخ داده شده',
            self::PENDING         => 'در حال بررسی',
            self::BASKET_COMPLETE => 'بسته شده',
        };
    }

    public static function getStatusName(int $statusId): string
    {
        return match ($statusId) {
            self::PENDING->value         => self::PENDING->label(),
            self::WAITING->value         => self::WAITING->label(),
            self::ANSWER->value          => self::ANSWER->label(),
            self::BASKET_COMPLETE->value => self::BASKET_COMPLETE->label(),
            default                      => 'وضعیت نامعتبر',
        };
    }

    public static function all(): array
    {
        return array_map(fn ($status) => $status->label(), self::cases());
    }
}

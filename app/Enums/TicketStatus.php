<?php

namespace App\Enums;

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
        $status = self::tryFrom($statusId);
        return $status ? $status->label() : 'وضعیت نامعتبر';
    }

    public static function all(): array
    {
        return array_map(fn ($status) => $status->label(), self::cases());
    }
}

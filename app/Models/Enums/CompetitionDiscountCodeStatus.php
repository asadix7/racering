<?php

namespace App\Models\Enums;

enum CompetitionDiscountCodeStatus: int
{
    case UN_USED   = 0;
    case USED     = 1;
    case RESERVED     = 2;

    public function label(): string
    {
        return match ($this) {
            self::UN_USED       => 'مصرف نشده',
            self::USED       => 'مصرف شده',
            self::RESERVED       => 'رزرو شده',
        };
    }

    public static function getStatusName(int $statusId): string
    {
        return match ($statusId) {
            self::UN_USED->value       => self::UN_USED->label(),
            self::USED->value     => self::USED->label(),
            self::RESERVED->value     => self::RESERVED->label(),
            default                    => 'وضعیت نامعتبر',
        };
    }

    public static function all(): array
    {
        return array_map(fn ($status) => $status->label(), self::cases());
    }


}

<?php

namespace App\Models\Enums;

enum ComplaintStatus: int
{
    case PENDING       = 0;
    case CONFIRMED     = 1;
    case FAILED        = 2;
    case ADMIN_CHECK   = 3;
    case ADMIN_FAILED  = 4;
    case ADMIN_CONFIRM = 5;

    public function label(): string
    {
        return match ($this) {
            self::PENDING       => 'در حال بررسی',
            self::CONFIRMED     => 'تایید شده',
            self::FAILED        => 'رد شده',
            self::ADMIN_CHECK   => 'درخواست بررسی توسط ادمین کل',
            self::ADMIN_FAILED  => 'رد شده توسط ادمین',
            self::ADMIN_CONFIRM => 'تایید شده توسط ادمین',
        };
    }

    public static function getStatusName(int $statusId): string
    {
        return match ($statusId) {
            self::PENDING->value       => self::PENDING->label(),
            self::CONFIRMED->value     => self::CONFIRMED->label(),
            self::FAILED->value        => self::FAILED->label(),
            self::ADMIN_CHECK->value   => self::ADMIN_CHECK->label(),
            self::ADMIN_FAILED->value  => self::ADMIN_FAILED->label(),
            self::ADMIN_CONFIRM->value => self::ADMIN_CONFIRM->label(),
            default                    => 'وضعیت نامعتبر',
        };
    }

    public static function all(): array
    {
        return array_map(fn ($status) => $status->label(), self::cases());
    }


    public static function availableStatusForOwner(): array
    {
        return [
            self::PENDING->value   => self::PENDING->label(),
            self::CONFIRMED->value => self::CONFIRMED->label(),
            self::FAILED->value    => self::FAILED->label(),
        ];
    }

    public static function availableStatusForAdmin(): array
    {
        return [
            self::ADMIN_CHECK->value   => self::ADMIN_CHECK->label(),
            self::ADMIN_CONFIRM->value => self::ADMIN_CONFIRM->label(),
            self::ADMIN_FAILED->value  => self::ADMIN_FAILED->label(),
        ];
    }
}

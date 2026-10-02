<?php

namespace App\Enums;

enum ReportStatusEnum: int
{
    case PENDING = 0;
    case RESOLVED = 1;
    case REJECTED = 2;

    public function label(): string
    {
        return match ($this) {
            self::PENDING         => 'در انتظار بررسی',
            self::RESOLVED          => 'تایید شده',
            self::REJECTED => 'رد شده',
        };
    }



}

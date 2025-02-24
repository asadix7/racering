<?php

namespace App\Enums;

enum MatchStatus: int
{
    case CANCELED = 0;
    case SCHEDULE_PENDING = 1;
    case STARTING = 2;
    case ONGOING = 3;
    case BREAK = 4;
    case FINISHED = 5;
    case RESULT_PENDING = 6;
    case WAITING_TO_START = 7;

    public static function isWinnerStatus( int $status): bool
    {
        return in_array($status, [self::ONGOING->value, self::FINISHED->value]);
    }

    public function label(): string
    {
        return match ($this) {
            self::CANCELED => 'کنسل شده',
            self::SCHEDULE_PENDING => 'در انتظار زمانبندی',
            self::STARTING => 'در حال شروع ...',
            self::ONGOING => 'در حال برگزاری',
            self::BREAK => 'در حال استراحت',
            self::FINISHED => 'تمام شده',
            self::RESULT_PENDING => 'در انتظار تعیین نتیجه',
            self::WAITING_TO_START => 'در انتظار شروع',
        };
    }

    public static function hasStartedOrFinished(): array
    {
        return [
            self::ONGOING->value,
            self::FINISHED->value,
        ];
    }

}


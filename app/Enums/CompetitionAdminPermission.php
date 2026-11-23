<?php

namespace App\Enums;

enum CompetitionAdminPermission: string
{
    case FULL         = 'full';
    case SET_TIME     = 'set_time';
    case SET_RESULT   = 'set_result';
    case DESCRIPTION  = 'description';
    case START_END    = 'start_end';
    case DRAW         = 'draw';
    case POSTPONE     = 'postpone';
    case CANCEL       = 'cancel';
    case GALLERY      = 'gallery';
    case BAN          = 'ban';
    case INVITE       = 'invite';
    case ENTRY_PRIZES = 'entry_prizes';
    case COMPLAINTS   = 'complaints';

    public const MAX_ADMINS = 3;

    public function label(): string
    {
        return match ($this) {
            self::FULL         => 'دسترسی کامل',
            self::SET_TIME     => 'تعیین زمان مسابقات',
            self::SET_RESULT   => 'تعیین نتایج',
            self::DESCRIPTION  => 'توضیحات',
            self::START_END    => 'شروع و پایان مسابقات',
            self::DRAW         => 'قرعه‌کشی و گروه‌بندی',
            self::POSTPONE     => 'تعویق مسابقات',
            self::CANCEL       => 'لغو مسابقات',
            self::GALLERY      => 'گالری مسابقات',
            self::BAN          => 'محرومیت',
            self::INVITE       => 'دعوت به مسابقات',
            self::ENTRY_PRIZES => 'ورودی و جوایز',
            self::COMPLAINTS   => 'اعتراضات',
        };
    }

    public static function values(): array
    {
        return array_map(fn(self $p) => $p->value, self::cases());
    }

    /** @return string[] persian labels of the given permission values (unknown values are skipped) */
    public static function labels(array $values): array
    {
        if (in_array(self::FULL->value, $values, true)) {
            return [self::FULL->label()];
        }

        return array_values(array_filter(array_map(fn($v) => self::tryFrom($v)?->label(), $values)));
    }
}

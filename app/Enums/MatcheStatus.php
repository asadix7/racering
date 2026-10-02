<?php

namespace App\Enums;

enum UserRestrictionType: int
{
    case FULL_BLOCK = 0;
    case COMMENT_BLOCK  = 1;

    case POST_ON_WALL_BLOCK         = 2;
    case POST_ON_ANY_WALL_BLOCK = 3;
    case COMPETITION_BLOCK = 4;

    public function label(): string
    {
        return match ($this) {
            self::FULL_BLOCK         => 'مسدود کامل',
            self::COMMENT_BLOCK          => ' محدودیت انتشار کامنت',
            self::POST_ON_WALL_BLOCK         => 'محدودیت انتشار پست بر روی دیوار خود',
            self::POST_ON_ANY_WALL_BLOCK => 'محدودیت انتشار پست بر روی دیوار  همه کاربر',
            self::COMPETITION_BLOCK => ' محرومیت شرکت در مسابقات',
        };
    }



}

<?php

namespace App\Enums;

enum UserTypes: int
{
    case BANED = 0;
    case GOD  = 1;
    case USER        = 2;
    case ADMIN = 3;

    public function label(): string
    {
        return match ($this) {
            self::BANED     => 'بن شده',
            self::GOD       => 'مدیرکل ',
            self::USER      => 'کاربر',
            self::ADMIN     => 'ادمین',
        };

    }

    public static function adminCases(){
        return [
            self::GOD->value,
            self::ADMIN->value
        ];

    }


}

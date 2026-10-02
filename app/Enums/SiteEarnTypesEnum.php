<?php

namespace App\Enums;

enum SiteEarnTypesEnum: int
{
    case TAX_OF_PAYMENT = 0;
    case COMPETITION = 1;
    case SMS  = 2;
    case VIP  = 3;
    case COMPETITION_CANCELLATION = 4;

    public function label(): string
    {
        return match ($this) {
            self::TAX_OF_PAYMENT         => 'درصد مالیات از هر خرید',
            self::COMPETITION          => 'کارمزد مسابقات شامل  ایجاد ',
            self::COMPETITION_CANCELLATION          => 'کارمزدلغو  مسابقات',
            self::SMS => 'هزینه پیامک ',
            self::VIP => 'خرید VIP ',
        };
    }



}

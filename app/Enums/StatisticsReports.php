<?php

namespace App\Enums;

use App\Models\Competition\Competition;
use App\Models\User;

enum StatisticsReports: int
{
    case COUNT_OF_ALL_USERS       = 0;
    case COUNT_OF_ALL_COMPETITIONS      = 1;
    case COUNT_OF_RUNNING_COMPETITIONS  = 2;
    case TOTAL_REWARDS_AMOUNT           = 3;
    case COUNT_OF_ALL_ORGANIZERS        = 4;

    public function label(): string
    {
        return match ($this) {
            self::COUNT_OF_ALL_USERS             => 'کل کاربران',
            self::COUNT_OF_ALL_COMPETITIONS      => 'کل مسابقات ایجاد شده',
            self::COUNT_OF_RUNNING_COMPETITIONS  => 'مسابقات درحال اجرا',
            self::TOTAL_REWARDS_AMOUNT           => 'میزان جوایز کل',
            self::COUNT_OF_ALL_ORGANIZERS        => 'تعداد کل برگزار کنندگان',

        };
    }

    public function getCount(): int|string
    {
        return match ($this) {
            self::COUNT_OF_ALL_USERS             => User::count(),
            self::COUNT_OF_ALL_COMPETITIONS      => Competition::count(),
            self::COUNT_OF_RUNNING_COMPETITIONS  => Competition::where("status", 3)->count(),
            self::TOTAL_REWARDS_AMOUNT           =>  number_format( ( (float)$this->getTotalRewards())),
            self::COUNT_OF_ALL_ORGANIZERS        => User::whereHas('competitions')->count(),
        };
    }


    private function getTotalRewards(): string
    {
        $totalRewards = Competition::all()->reduce(function ($carry, $competition) {
            $prizes = $competition->prizes();
            if (!is_null($prizes)) {
                $awards = collect(json_decode($prizes->value));
                $carry += $awards->sum('amount');
            }
            return $carry;
        }, 0);

        return $totalRewards;

    }

    public static function all(): array
    {
        return array_map(fn ($status) => ['id' => $status->value, 'name' => $status->label()], self::cases());
    }


}

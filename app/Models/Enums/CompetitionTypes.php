<?php

namespace App\Models\Enums;

class CompetitionTypes
{
    public const ELIMINATION = "elimination";
    public const GROUP       = "group";
    public const LEAGUE      = "league";

    public const ELIMINATION_ID = 1;
    public const LEAGUE_ID      = 2;

    public const GROUP_ID = 3;




    public static function getLabel(string $status): string
    {
        return  match ($status) {
            self::ELIMINATION => "تک حذفی ",
            self::LEAGUE      => "لیگ",
            self::GROUP       => "گروهی",
            default           => throw new \InvalidArgumentException('Unexpected match value'),
        };
    }

    public static function getTypeId(string $status): string
    {
        return  match ($status) {
            self::ELIMINATION => self::ELIMINATION_ID,
            self::LEAGUE      => self::LEAGUE_ID,
            self::GROUP       => self::GROUP_ID,
            default           => throw new \InvalidArgumentException('Unexpected match value'),
        };
    }


    public static function getAllTypes(): array
    {
        return [
            (object) [
                "routeName" => "dashboard.competitions.create.custom",
                "name"      => self::ELIMINATION,
                "title"     => self::getLabel(CompetitionTypes::ELIMINATION),
                "id"        => self::getTypeId(self::ELIMINATION),
            ],

            (object) [
                "routeName" => "dashboard.competitions.create.custom",
                "name"      => self::LEAGUE,
                "title"     => self::getLabel(CompetitionTypes::LEAGUE),
                "id"        => self::getTypeId(self::LEAGUE),
            ],

            (object) [
                "routeName" => "dashboard.competitions.create.custom",
                "name"      => self::GROUP,
                "title"     => self::getLabel(CompetitionTypes::GROUP),
                "id"        => self::getTypeId(self::GROUP),
            ],
        ];
    }
}

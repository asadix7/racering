<?php

namespace App\Competition;

use App\Competition\Strategies\EliminationBaseCompetitionStrategy;
use App\Competition\Strategies\GroupBaseCompetitionStrategy;
use App\Competition\Strategies\LeagueBaseCompetitionStrategy;
use InvalidArgumentException;

class CompetitionStrategyFactory
{
    public const ELIMINATION             = "elimination";
    public const GROUP                   = "group";
    public const LEAGUE                  = "league";
    public const ELIMINATION_TYPE_NUMBER = 1;
    public const LEAGUE_TYPE_NUMBER      = 2;
    public const GROUP_TYPE_NUMBER       = 3;

    public const EliminationMatches = 0;
    public const LeagueMatches      = 2;
    public const GroupingMatches    = 3;

    public const StartGroupingMatchesStep  = "0";
    public const FinishGroupingMatchesStep = "1";


    public const HomeMatchesInLeague = "2";
    public const WayMatchesInLeague  = "3";







    public static function make($type)
    {
        $dependencies = app()->make(CompetitionDependencies::class);

        switch ($type) {
            case self::ELIMINATION:
            case self::ELIMINATION_TYPE_NUMBER:
                return new EliminationBaseCompetitionStrategy($dependencies);
            case self::GROUP:
            case self::GROUP_TYPE_NUMBER:
                return new GroupBaseCompetitionStrategy($dependencies);
            case self::LEAGUE:
            case self::LEAGUE_TYPE_NUMBER:
                return new LeagueBaseCompetitionStrategy($dependencies);
            default:
                throw new InvalidArgumentException("Unsupported competition type: {$type}");
        }
    }

    public static function getMorphNameOfType(int $type): string
    {
        return  match ($type) {
            self::ELIMINATION_TYPE_NUMBER => self::ELIMINATION,
            self::GROUP_TYPE_NUMBER       => self::GROUP,
            self::LEAGUE_TYPE_NUMBER      => self::LEAGUE,
            default                       => self::ELIMINATION,
        };
    }
    public static function getMorphTypeOfName(string $type): int
    {
        return  match ($type) {
            self::ELIMINATION => self::ELIMINATION_TYPE_NUMBER,
            self::GROUP       => self::GROUP_TYPE_NUMBER,
            self::LEAGUE      => self::LEAGUE_TYPE_NUMBER,
            default           => self::ELIMINATION_TYPE_NUMBER,
        };
    }
}

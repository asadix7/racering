<?php

declare(strict_types=1);

namespace App\UniversalRanking\Facades;

use Illuminate\Support\Facades\Facade;
use App\UniversalRanking\UniversalRankingService;

/**
 * @method static array processMatch(\Saadat\UniversalRanking\Match $match, array $ratings, array $games, array $gains, array $levels, array $histories = [])
 */
final class UniversalRanking extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return UniversalRankingService::class;
    }
}

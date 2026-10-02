<?php

declare(strict_types=1);

namespace App\UniversalRanking;

use Illuminate\Support\ServiceProvider;

final class UniversalRankingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/universal_ranking.php', 'universal_ranking');

        $this->app->singleton(UniversalRankingService::class, function () {
            return new UniversalRankingService();
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/universal_ranking.php' => config_path('universal_ranking.php'),
        ], 'config');
    }
}

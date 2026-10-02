<?php

namespace App\Providers;

use App\Services\UserReport\Command\UserReportCommandService;
use App\Services\UserReport\Interfaces\UserReportCommandInterface;
use App\Services\UserReport\Interfaces\UserReportQueryInterface;
use App\Services\UserReport\Interfaces\UserReportRepositoryInterface;
use App\Services\UserReport\Query\UserReportQueryService;
use App\Services\UserReport\Repository\UserReportRepository;
use Illuminate\Support\ServiceProvider;

class UserReportServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {

        $this->app->bind(UserReportCommandInterface::class, UserReportCommandService::class);
        $this->app->bind(UserReportQueryInterface::class, UserReportQueryService::class);
        $this->app->bind(UserReportRepositoryInterface::class, UserReportRepository::class);

    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        //
    }
}

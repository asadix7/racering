<?php

namespace App\Console;

use App\Jobs\SendInactiveUserNotificationJob;
use App\Jobs\UpdateCompetitionStatusJob;
use App\Services\MonthlyChartService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {

        $schedule->command('sitemap:generate --ping')->dailyAt('03:00')->withoutOverlapping();

        $schedule->call(function () {
            app(MonthlyChartService::class)->refresh();
        })->name('charts:refresh-monthly')->dailyAt('04:00')->withoutOverlapping();

        $schedule->command('teams:expire-membership-requests')->everyTenMinutes()->withoutOverlapping();
        $schedule->call(fn () => app(\App\Services\Team\Finance\TeamMembershipLifecycle::class)->run())
            ->name('teams:expire-paid-memberships')->everyTenMinutes()->withoutOverlapping();
        $schedule->command('orders:expire-pending')->everyTenMinutes()->withoutOverlapping();
        $schedule->job(new UpdateCompetitionStatusJob)->everyMinute();
        $schedule->command('matches:auto-confirm')->everyMinute()->withoutOverlapping();
        $schedule->job(new SendInactiveUserNotificationJob)->daily();


    }



    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}

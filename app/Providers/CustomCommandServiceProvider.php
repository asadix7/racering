<?php

namespace App\Providers;

use App\Competition\Commands\CommandHandler;
use Illuminate\Support\ServiceProvider;

class CustomCommandServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton('FrontendCommands', function ($app) {
            $handler = new CommandHandler();
            $handler->registerFrontendCommands();
            return $handler;
        });

        $this->app->singleton("BaseCompetitionCommands", function ($app) {
            $handler = new CommandHandler();
            $handler->registerBaseCompetitionCommands(); // دستورات مورد نیاز را ثبت می‌کنیم
            return $handler;
        });

        $this->app->singleton("BaseMatchCommands", function ($app) {
            $handler = new CommandHandler();
            $handler->registerBaseMatchCommands(); // دستورات مورد نیاز را ثبت می‌کنیم
            return $handler;
        });

        $this->app->singleton("WithdrawTournamentCommands", function ($app) {
            $handler = new CommandHandler();
            $handler->registerWithdrawTournamentCommands(); // دستورات مورد نیاز را ثبت می‌کنیم
            return $handler;
        });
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

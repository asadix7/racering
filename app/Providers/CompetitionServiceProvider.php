<?php

namespace App\Providers;

use App\Competition\Commands\CommandHandler;
use App\Competition\CompetitionDependencies;
use App\Competition\CompetitionStrategyFactory;
use App\Competition\GameOrganizer;
use App\Competition\Strategies\EliminationBaseCompetitionStrategy;
use App\Competition\Strategies\GroupBaseCompetitionStrategy;
use App\Competition\Strategies\LeagueBaseCompetitionStrategy;
use App\Competition\Validator;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Grouping\GroupMatch;
use App\Models\Competition\Leauge\LeagueMatch;
use App\Services\AwardsManager;
use App\Services\CompetitionService;
use App\Services\DiscountService;
use App\Services\IncomeService;
use App\Services\LocationManager;
use App\Services\Order\BuyCompetitionTicketHandler;
use App\Services\Order\OrderService;
use App\Services\Payment\GatewayPayment;
use App\Services\Payment\WalletPayment;
use App\Services\PlatformManager;
use App\Services\RestrictionsManager;
use App\Services\RetryChancesManager;
use App\Services\Vip\VIPFeatures;
use App\Services\WinnerRulesManager;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class CompetitionServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(Validator::class, Validator::class);
        $this->app->bind(RetryChancesManager::class, RetryChancesManager::class);
        $this->app->bind(LocationManager::class, LocationManager::class);


        $this->app->bind(CompetitionDependencies::class, function ($app) {
            return new CompetitionDependencies(
                $app->make(AwardsManager::class),
                $app->make(RetryChancesManager::class),
                $app->make(LocationManager::class),
                $app->make(RestrictionsManager::class),
                $app->make(PlatformManager::class),
                $app->make(WinnerRulesManager::class),
                $app->make(Validator::class),
                $app->make(GameOrganizer::class),
                $app->make(VIPFeatures::class),
                $app->make(IncomeService::class),
            );
        });



        /*     $this->app->bind(Validator::class, function ($app) {

                 // ایجاد یک نمونه از Request
                 $request = $app->make(Request::class);
                 // ایجاد یک نمونه از Validator با استفاده از Request
                 return new Validator($request);
             });*/

        $this->app->bind(CompetitionService::class, CompetitionService::class);

        $this->app->bind(OrderService::class, OrderService::class);
        $this->app->bind(DiscountService::class, DiscountService::class);

        $this->app->bind(CommandHandler::class, function ($app) {
            return new CommandHandler();
        });

        $this->app->bind(EliminationBaseCompetitionStrategy::class, function ($app) {
            return new EliminationBaseCompetitionStrategy($app->make(CompetitionDependencies::class));
        });

        $this->app->bind(GroupBaseCompetitionStrategy::class, function ($app) {
            return new GroupBaseCompetitionStrategy($app->make(CompetitionDependencies::class));
        });

        $this->app->bind(LeagueBaseCompetitionStrategy::class, function ($app) {
            return new LeagueBaseCompetitionStrategy($app->make(CompetitionDependencies::class));
        });

        $this->app->bind(WalletPayment::class, function ($app) {
            return new WalletPayment($app->make(OrderService::class));
        });

        $this->app->bind(GatewayPayment::class, function ($app) {
            return new GatewayPayment($app->make(OrderService::class));
        });




    }

    public function boot()
    {
        Relation::morphMap([
            CompetitionStrategyFactory::ELIMINATION => Matches::class,
            CompetitionStrategyFactory::GROUP       => GroupMatch::class,
            CompetitionStrategyFactory::LEAGUE      => LeagueMatch::class,
        ]);
    }
}

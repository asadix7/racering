<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * This is used by Laravel authentication to redirect users after login.
     *
     * @var string
     */
    public const HOME = '/';

    //protected $namespace = 'App\Http\Controllers';


    /**
     * The controller namespace for the application.
     *
     * When present, controller route declarations will automatically be prefixed with this namespace.
     *
     * @var string|null
     */
    // protected $namespace = 'App\\Http\\Controllers';

    /**
     * Define your route model bindings, pattern filters, etc.
     *
     * @return void
     */
    public function boot()
    {
        //Artisan::call('optimize');
        //        $this->configureRateLimiting();
        //
        $this->routes(function () {
            Route::prefix('api')
                ->middleware('api')
                ->namespace($this->namespace)
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->namespace($this->namespace)
                ->group(base_path('routes/web.php'));

            Route::middleware(['web',"admin", 'auth','Privileges'])
                ->prefix('admin')
                ->namespace($this->namespace)
                ->group(base_path('routes/admin.php'));

            Route::middleware(['web', 'auth','Privileges'])
                ->prefix('dashboard')
                ->namespace($this->namespace)
                ->group(base_path('routes/dashboard.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */
    protected function configureRateLimiting()
    {
        //        RateLimiter::for('api', function (Request $request) {
        //            return Limit::perMinute(60)->by(optional($request->user())->id ?: $request->ip());
        //        });

        //        RateLimiter::for('login_attempt', function (Request $request){
        //            return Limit::perMinutes(10,5)->response(function ($sas,$rer) use($request){
        //                return Redirect::route('login.confirm',$request->only(['confirmWith','device']))->withErrors([__('auth.throttle',['minutes'=>ceil($rer['Retry-After']/60)])]);
        //            });
        //        });
    }
}

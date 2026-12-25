<?php

namespace App\Providers;

use App\Models\BlogPost;
use App\Models\Comment;
use App\Models\Competition\Competition;
use App\Models\Competition\Elimination\Matches;
use App\Models\Event;
use App\Models\FAQ;
use App\Models\FrozenAssets;
use App\Models\Game;
use App\Models\Menu;
use App\Models\Options;
use App\Models\Order;
use App\Models\Page;
use App\Models\Rule;
use App\Models\Ticket;
use App\Models\Tweet;
use App\Models\Unregistered;
use App\Models\User;
use App\Services\Complaint\ComplaintService;
use App\Services\Complaint\ComplaintServiceInterface;
use App\Services\Ticket\TicketService;
use App\Services\Ticket\TicketServiceInterface;
use App\Services\WinnerRulesManager;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(WinnerRulesManager::class, function ($app) {
            return new WinnerRulesManager();
        });

        $this->app->bind(ComplaintServiceInterface::class, function ($app) {
            return new ComplaintService();
        });

        $this->app->bind(TicketServiceInterface::class, function ($app) {
            return new TicketService();
        });

        // بررسی اینکه آیا درخواست به پنل کاربری است
        if ($this->app->request->is('userpanel/*')) {
            $this->app->register(\App\Providers\CustomCommandServiceProvider::class);
        }








        //register
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot(UrlGenerator $url)
    {
        Paginator::useBootstrap();

        if ((bool)env('FORCE_SSL', 0)) {
            $url->forceScheme('https');
        }

        if ($this->app->environment('production')) {
            $url->forceScheme('https');
        }



        Relation::morphMap([
            'User'         => User::class,
            'Game'         => Game::class,
            'Event'        => Event::class,
            'Competitions' => Competition::class,
            'Match'        => Matches::class,
            'BlogPost'     => BlogPost::class,
            'Page'         => Page::class,
            'FAQ'          => FAQ::class,
            'Unregistered' => Unregistered::class,
            'Team'         => \App\Models\Team::class,
            'Ticket'       => Ticket::class,
            'Comment'      => Comment::class,
            'Rule'         => Rule::class,
            'FrozenAssets' => FrozenAssets::class,
            'Order'        => Order::class,
            'Tweet'        => Tweet::class,
        ]);

        //Set Config Variables
        if (!config('app.cached')) {
            try {
                // make Uploads Dir Public
             //   Artisan::call('storage:link');

                $this->cacheOptions();

                // Setup Dynamic ShortCodes
                $this->shortCodes();

                // Setup Gateway Configs
                $this->configGateway();

                config(['app.cached' => true]);
            } catch (\Exception $e) {
                // Migrating ...
                //admin Notification
            }
        }

        try {
            $smtpConfig = [
                'host' => Options::firstWhere('key', 'smtp_server')?->value ?? 'smtp.mailgun.org',
                'port' => Options::firstWhere('key', 'smtp_port')?->value ?? 587,
                'username' => Options::firstWhere('key', 'smtp_user')?->value ?? null,
                'password' => Options::firstWhere('key', 'smtp_pass')?->value ?? null,
            ];
            Config::set('mail.mailers.smtp.host', $smtpConfig['host']);
            Config::set('mail.from.address', $smtpConfig['username']);
            Config::set('mail.mailers.smtp.port', $smtpConfig['port']);
            Config::set('mail.mailers.smtp.username', $smtpConfig['username']);
            Config::set('mail.mailers.smtp.password', $smtpConfig['password']);
            Config::set('mail.mailers.smtp.encryption', 'tls');
            //dd(config('mail.mailers.smtp'));

          //  Config::set('mail.custom', $smtpConfig);
         //   dd($smtpConfig, config('mail.custom'), config('mail.mailers.custom'));

        } catch (\Exception $e) {
            \Log::error('Failed to set SMTP config: ' . $e->getMessage());
        }


    }

    private function shortCodes()
    {
        //About Us - Head
        if (config()->has('app.theme.about.head')) {
            config(['app.shortcodes.about-head' => '<div class="about-us__image-top-out"> <div class="about-us__image-top"> <div class="row p30 align-items-center"> <div class="col-xl-12"> <figure class="about-us__image-top-image">' .
                '<img src="' . config('app.theme.about.head.logo') . '" alt="' . config('app.name') . '" title="' . config('app.name') . '"></figure> </div><div class="col-xl-12"> <div class="about-us__descriptions"> <div class="about-us__social"> <ul> <li> <a> <i class="icon-email"></i> </a> </li><li> <a> <i class="icon-cell"></i> </a> </li><li> <a> <i class="icon-map-mark"></i> </a> </li></ul> </div>' .
                '<h2>' . config('app.theme.about.head.title') . '</h2>' .
                ' <span>' . config('app.theme.about.head.first-caption') . '</span>' .
                '<em>' . config('app.theme.about.head.second-caption') . '</em></div></div></div></div></div>']);
        }

        //About Us - Awards
        if (config()->has('app.theme.about.awards') && count($awards = collect(config('app.theme.about.awards'))) > 0) {
            $html = '<div class="about-us__awards">';
            if ($awards->count() > 4) {
                $html .= '<div class="swiper-prev"> <i class="icon-arr-right-bold"></i> </div>';
            }
            $html .= '<div class="swiper-container"> <div class="swiper-wrapper">';
            foreach ($awards as $award) {
                $html .= '<div class="swiper-slide"> <div class="about-us__award-item"> <figure> <img src="' . $award['picture'] . '" alt="' . $award['title'] . '" title="' . $award['title'] . '"> </figure> <h3>' . $award['title'] . '</h3> <span>' . $award['description'] . '</span> </div></div>';
            }
            $html .= '</div></div>';
            if ($awards->count() > 4) {
                $html .= '<div class="swiper-next"><i class="icon-arr-left-bold"></i></div>';
            }
            $html .= '</div>';
            config(['app.shortcodes.about-awards' => $html]);
        }

        //About Us - Our Team
        if (config()->has('app.theme.about.team') && count($team = collect(config('app.theme.about.team'))) > 0) {
            $html = ' <div class="about-us__our-teams"> <div class="swiper-container"> <div class="swiper-wrapper">';
            foreach ($team as $user) {
                $html .= '<div class="swiper-slide"> <div class="about-us__our-teams-item"> <div class="about-us__our-teams-item-pic"> <img src="' . $user['picture'] . '" alt="' . $user['name'] . '" title="' . $user['name'] . '"> <div class="about-us__our-teams-item-blur"> <img src="' . $user['picture'] . '" alt="' . $user['name'] . '" title="' . $user['name'] . '"> </div></div><div class="about-us__our-teams-item-over"> <div class="about-us__our-teams-item-title"> <h3>' . $user['name'] . '</h3> <span>' . $user['position'] . '</span></div><div class="about-us__social-team"><ul>';
                if (!is_null($user['socials']['instagram'])) {
                    $html .= '<li><a href="' . $user['socials']['instagram'] . '" title="' . $user['name'] . '"><i class="icon-wave2 first-shape"></i></a></li>';
                }
                if (!is_null($user['socials']['linkedin'])) {
                    $html .= '<li> <a href="' . $user['socials']['linkedin'] . '" title="' . $user['name'] . '"><i class="icon-wave2 second-shape"></i></a></li>';
                }
                $html .= '</ul></div></div></div></div>';
            }
            $html .= '</div></div></div>';
            config(['app.shortcodes.about-team' => $html]);
        }
    }
    private function cacheOptions()
    {
        config(['app.name' => Options::firstWhere('key', 'appName')->value]);
        config(['app.url' => Options::firstWhere('key', 'appUrl')->value]);
        config(['app.excerpt' => Options::firstWhere('key', 'appExcerpt')->value]);
        config(['app.description' => Options::firstWhere('key', 'appDescription')->value]);
        config(['app.tags' => Options::firstWhere('key', 'appTags')->value]);
        config(['app.logo' => Options::firstWhere('key', 'appLogo')->value]);
        config(['app.logo-sm' => Options::firstWhere('key', 'appSmLogo')->value]);
        $favicon = Options::firstWhere('key', 'appFavicon')?->value;
        $validExternalFavicon = is_string($favicon) && preg_match('/^https?:\\/\\//i', $favicon) === 1;
        $validLocalFavicon = is_string($favicon) && is_file(public_path(ltrim($favicon, '/')));

        if (!$validExternalFavicon && !$validLocalFavicon) {
            $favicon = config('app.favicon');
        }

        config(['app.favicon' => $favicon]);
        config(['app.comments.autoConfirm' => (bool)Options::firstWhere('key', 'commentsAutoConfirm')->value]);
        config(['app.theme' => json_decode(Options::firstWhere('key', 'themeOptions')->value, true)]);
        config(['services.google.client_id' => Options::firstWhere('key', 'googleClientId')->value]);
        config(['services.google.client_secret' => Options::firstWhere('key', 'googleClientSecret')->value]);
        config(['services.google.redirect' => Options::firstWhere('key', 'googleClientRedirect')->value]);
        config(['services.discord.client_id' => Options::firstWhere('key', 'discordClientId')->value]);
        config(['services.discord.client_secret' => Options::firstWhere('key', 'discordClientSecret')->value]);
        config(['services.discord.redirect' => Options::firstWhere('key', 'discordClientRedirect')->value]);
        config(['services.facebook.client_id' => Options::firstWhere('key', 'facebookClientId')->value]);
        config(['services.facebook.client_secret' => Options::firstWhere('key', 'facebookClientSecret')->value]);
        config(['services.facebook.redirect' => Options::firstWhere('key', 'facebookClientRedirect')->value]);
        //Cache Menus
        $nav_menus = Menu::where('menu_id', '<>', null)->where('parent_id', null)->get();
        // Menus belong to a user in the database, so a fresh installation
        // uses built-in navigation until an administrator creates custom menus.
        $lists = [
            'main-menu' => [
                ['title' => 'راهنمای کاربران', 'url' => '/faq'],
                ['title' => 'مسابقات', 'url' => '/tournaments'],
            ],
            'quick-access' => [
                ['title' => 'مسابقات', 'url' => '/tournaments'],
                ['title' => 'رنکینگ', 'url' => '/rankings'],
                ['title' => 'مجریان مسابقه', 'url' => '/moderators'],
                ['title' => 'قوانین و شرایط', 'url' => '/rules'],
            ],
            'user-access' => [
                ['title' => 'پیشخوان', 'url' => '/dashboard'],
                ['title' => 'کیف پول', 'url' => '/dashboard/wallet'],
                ['title' => 'تنظیمات حساب', 'url' => '/dashboard/settings'],
                ['title' => 'برنامه بازی‌های من', 'url' => '/dashboard/matches'],
            ],
        ];
        foreach ($nav_menus as $nav_menu) {
            $lists[$nav_menu->menu_id] = getMenu($nav_menu->id);
        }
        config(['app.nav-menu' => $lists]);
    }
    private function configGateway()
    {
        $gateway = json_decode(Options::firstWhere('key', 'gateway')->value, true);
        config(['payment.default' => $gateway['default'] ?? 'idpay']);
        foreach ((array)@$gateway['drivers'] as $key => $driver) {
            foreach ((array)@$driver['config'] as $config_id => $config_value) {
                config(["payment.drivers.{$key}.{$config_id}" => $config_value]);
            }
        }
    }
}

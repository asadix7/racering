<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SettingController extends Controller
{
    public function index()
    {


/*
        $options = ['key' => 'gateway', 'value' => json_encode([
            'default' => 'idpay',
            'drivers' => [
                'idpay' => [
                    'name'        => 'آیدی پی',
                    'description' => 'API Key یا Merchant ID دریافتی از درگاه را وارد کنید',
                    'config'      => [
                        'merchantId' => '6a7f99eb-7c20-4412-a972-6dfb7cd253a4',
                    ],
                ],
                'zarinpal' => [
                    'name'        => 'زرین پال',
                    'description' => 'API Key یا Merchant ID دریافتی از درگاه را وارد کنید',
                    'config'      => [
                        'merchantId' => '00000000000000000000000000000000',
                    ],
                ],
                'payping' => [
                    'name'        => 'پی‌پینگ',
                    'description' => 'API Key یا Merchant ID دریافتی از درگاه را وارد کنید',
                    'config'      => [
                        'merchantId' => '',
                    ],
                ],
                'asanpardakht' => [
                    'name'        => 'آسان پرداخت',
                    'description' => 'نام کاربری و رمز عبور و Merchant ID دریافتی از درگاه را وارد کنید',
                    'config'      => [
                        'username'         => '',
                        'password'         => '',
                        'merchantConfigID' => '',
                    ],
                ],
                'behpardakht' => [
                    'name'        => 'به پرداخت',
                    'description' => 'نام کاربری و رمز عبور و Merchant ID دریافتی از درگاه را وارد کنید',
                    'config'      => [
                        'username'   => '',
                        'password'   => '',
                        'terminalId' => '',
                    ],
                ],
                'sepehr' => [
                    'name'        => 'سپهر (صادرات)',
                    'description' => 'API Key یا Merchant ID دریافتی از درگاه را وارد کنید',
                    'config'      => [
                        'terminalId' => '',
                    ],
                ],
            ],
        ])];

        DB::table('options')->insert($options);

        dd(Options::firstWhere('key', 'gateway'));

        Options::firstWhere('key', 'gateway')->delete();
*/



        $gateway = [];
        if (Options::firstWhere('key', 'gateway')) {
            $gateway = json_decode(Options::firstWhere('key', 'gateway')->value, true);
        }


        $settings = [
            'app' => [
                'name'                      => Options::firstWhere('key', 'appName')->value,
                'url'                       => Options::firstWhere('key', 'appUrl')->value,
                'excerpt'                   => Options::firstWhere('key', 'appExcerpt')->value,
                'description'               => Options::firstWhere('key', 'appDescription')->value,
                'tags'                      => Options::firstWhere('key', 'appTags')->value,
                'logo'                      => Options::firstWhere('key', 'appLogo')->value,
                'logo-sm'                   => Options::firstWhere('key', 'appSmLogo')->value,
                'OTPtype'                   => Options::firstWhere('key', 'OTPtype')->value,
                'favicon'                   => Options::firstWhere('key', 'appFavicon')->value,
                'smtp_server'               => Options::firstWhere('key', 'smtp_server')->value,
                'smtp_user'                 => Options::firstWhere('key', 'smtp_user')->value,
                'smtp_pass'                 => Options::firstWhere('key', 'smtp_pass')->value,
                'smtp_port'                 => Options::firstWhere('key', 'smtp_port')->value,
                'cansel_time_range_offline' => Options::firstWhere('key', 'cansel_time_range_offline')->value ?? 0,
                'cansel_time_range_online'  => Options::firstWhere('key', 'cansel_time_range_online')->value  ?? 0,
                'cansel_site_porsant'       => Options::firstWhere('key', 'cansel_site_porsant')->value       ?? 0,
                'active_authentication'     => Options::firstWhere('key', 'active_authentication')->value     ?? 0,


                "require_meli_authentication"=> Options::query()->firstWhere("key",  "require_meli_authentication")->value ?? 0,
                "require_bankCart_authentication"=> Options::query()->firstWhere("key",  "require_bankCart_authentication")->value ?? 0,
                "require_bankAccountNumber_authentication"=> Options::query()->firstWhere("key",  "require_bankAccountNumber_authentication")->value ?? 0,
                "require_bankName_authentication"=> Options::query()->firstWhere("key",  "require_bankName_authentication")->value ?? 0,
                "require_bankSheba_authentication"=> Options::query()->firstWhere("key",  "require_bankSheba_authentication")->value ?? 0,
                "require_meliPic_authentication"=> Options::query()->firstWhere("key",  "require_meliPic_authentication")->value ?? 0,
                "require_selfiPic_authentication"=> Options::query()->firstWhere("key",  "require_selfiPic_authentication")->value ?? 0,




                'deactivate_system'         => Options::firstWhere('key', 'deactivate_system')->value         ?? 0,
                'search_console_meta'       => Options::firstWhere('key', 'search_console_meta')->value       ?? '',
                'analytics_meta'            => Options::firstWhere('key', 'analytics_meta')->value            ?? '',
            ],
            'users' => [
                'socials' => json_decode(Options::firstWhere('key', 'socials')->value, true),
            ],
            'login' => [
                'discordLogin'           => Options::firstWhere('key', 'loginWithDiscord')->value,
                'googleLogin'            => Options::firstWhere('key', 'loginWithGoogle')->value,
                'facebookLogin'          => Options::firstWhere('key', 'loginWithFacebook')->value,
                'googleClientId'         => Options::firstWhere('key', 'googleClientId')->value,
                'googleClientSecret'     => Options::firstWhere('key', 'googleClientSecret')->value,
                'googleClientRedirect'   => Options::firstWhere('key', 'googleClientRedirect')->value,
                'discordClientId'        => Options::firstWhere('key', 'discordClientId')->value,
                'discordClientSecret'    => Options::firstWhere('key', 'discordClientSecret')->value,
                'discordClientRedirect'  => Options::firstWhere('key', 'discordClientRedirect')->value,
                'facebookClientId'       => Options::firstWhere('key', 'facebookClientId')->value,
                'facebookClientSecret'   => Options::firstWhere('key', 'facebookClientSecret')->value,
                'facebookClientRedirect' => Options::firstWhere('key', 'facebookClientRedirect')->value,
            ],
            'gateway' => [
                'default' => @$gateway['default'],
                'drivers' => (array)@$gateway['drivers'],
            ],
            'financial' => [
                'feePercent' => Options::firstWhere('key', 'feePercentage')->value,
                'cashBack'   => Options::firstWhere('key', 'cashBack')->value,
                'useCoupons' => Options::firstWhere('key', 'useCoupons')->value,
            ],
            'comments' => [
                'autoConfirm' => (bool) optional(Options::firstWhere('key', 'commentsAutoConfirm'))->value,
                'activate'    => (bool)!optional(Options::firstWhere('key', 'commentsActivate'))->value,
                'antiSpamCommentsMax' => optional(Options::firstWhere('key', 'antiSpamCommentsMax'))->value ?? 5,
                'antiSpamCommentsDecay' => optional(Options::firstWhere('key', 'antiSpamCommentsDecay'))->value ?? 600,
                'antiSpamPostsMax' => optional(Options::firstWhere('key', 'antiSpamPostsMax'))->value ?? 5,
                'antiSpamPostsDecay' => optional(Options::firstWhere('key', 'antiSpamPostsDecay'))->value ?? 600,
                'antiSpamMessagesMinuteMax' => optional(Options::firstWhere('key', 'antiSpamMessagesMinuteMax'))->value ?? 20,
                'antiSpamMessagesHourMax' => optional(Options::firstWhere('key', 'antiSpamMessagesHourMax'))->value ?? 100,
                'antiSpamFollowsMax' => optional(Options::firstWhere('key', 'antiSpamFollowsMax'))->value ?? 30,
                'antiSpamFollowsDecay' => optional(Options::firstWhere('key', 'antiSpamFollowsDecay'))->value ?? 600,
                'antiSpamBlockMinutes' => optional(Options::firstWhere('key', 'antiSpamBlockMinutes'))->value ?? 15,
                'antiSpamCommentsDuplicate' => (bool) (int) (optional(Options::firstWhere('key', 'antiSpamCommentsDuplicate'))->value ?? 1),
                'antiSpamPostsDuplicate' => (bool) (int) (optional(Options::firstWhere('key', 'antiSpamPostsDuplicate'))->value ?? 1),
                'antiSpamMessagesDuplicate' => (bool) (int) (optional(Options::firstWhere('key', 'antiSpamMessagesDuplicate'))->value ?? 1),
                'antiSpamFollowsDuplicate' => (bool) (int) (optional(Options::firstWhere('key', 'antiSpamFollowsDuplicate'))->value ?? 1),
            ],
            'VIP' => $this->fetchVIPOptions(),

        ];



        return view('admin.settings.settings', compact('settings'));
    }
    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'appName'                => 'required|string|max:255',
            'appUrl'                 => 'required|url',
            'appExcerpt'             => 'required|string|max:255',
            'appDescription'         => 'nullable|string',
            'appTags'                => 'nullable|string',
            'appLogo'                => 'nullable|file|mimes:png',
            'appLogoSm'              => 'nullable|file|mimes:png',
            'appFavicon'             => 'nullable|file|mimes:ico',
            'loginWithDiscord'       => 'nullable|string|in:on,off',
            'discordClientId'        => 'nullable|string',
            'discordClientSecret'    => 'nullable|string',
            'discordClientRedirect'  => 'nullable|string',
            'loginWithGoogle'        => 'nullable|string|in:on,off',
            'googleClientId'         => 'nullable|string',
            'googleClientSecret'     => 'nullable|string',
            'googleClientRedirect'   => 'nullable|string',
            'loginWithFacebook'      => 'nullable|string|in:on,off',
            'facebookClientId'       => 'nullable|string',
            'facebookClientSecret'   => 'nullable|string',
            'facebookClientRedirect' => 'nullable|string',
            'gateway.default'        => 'required|string',
            'gateway.drivers'        => ['required', 'array'],
            'feePercent'             => 'required|integer|min:0|max:100',
            'cashBack'               => 'required|integer|min:0|max:100',
            'useCoupons'             => 'nullable|string|in:on,off',
            'socials'                => 'required|array',
            'commentsAutoConfirm'    => 'nullable|string|in:on,off',
            'commentsActivate'       => 'nullable|string|in:on,off',
            'antiSpamCommentsMax' => 'required|integer|min:1|max:1000',
            'antiSpamCommentsDecay' => 'required|integer|min:1|max:86400',
            'antiSpamPostsMax' => 'required|integer|min:1|max:1000',
            'antiSpamPostsDecay' => 'required|integer|min:1|max:86400',
            'antiSpamMessagesMinuteMax' => 'required|integer|min:1|max:10000',
            'antiSpamMessagesHourMax' => 'required|integer|min:1|max:100000',
            'antiSpamFollowsMax' => 'required|integer|min:1|max:10000',
            'antiSpamFollowsDecay' => 'required|integer|min:1|max:86400',
            'antiSpamBlockMinutes' => 'required|integer|min:1|max:10080',
            'antiSpamCommentsDuplicate' => 'nullable|string|in:on,off',
            'antiSpamPostsDuplicate' => 'nullable|string|in:on,off',
            'antiSpamMessagesDuplicate' => 'nullable|string|in:on,off',
            'antiSpamFollowsDuplicate' => 'nullable|string|in:on,off',
        ]);
        $results = [];
        if ($validator->fails()) {
            $results['ok']  = false;
            $results['err'] = $validator->messages();
            return $results;
        }
        $results['ok'] = true;




        if (config('app.name') !== $request->appName) {
            $appName        = Options::firstWhere('key', 'appName');
            $appName->value = $request->appName;
            $appName->update();
        }

        if (config('app.url') !== $request->appUrl) {
            $appUrl        = Options::firstWhere('key', 'appUrl');
            $appUrl->value = $request->appUrl;
            $appUrl->update();
        }

        if (config('app.excerpt') !== $request->appExcerpt) {
            $appExcerpt        = Options::firstWhere('key', 'appExcerpt');
            $appExcerpt->value = $request->appExcerpt;
            $appExcerpt->update();
        }

        if (config('app.description') !== $request->appDescription) {
            $appDescription        = Options::firstWhere('key', 'appDescription');
            $appDescription->value = $request->appDescription;
            $appDescription->update();
        }

        if (config('app.description') !== $request->appDescription) {
            $appDescription        = Options::firstWhere('key', 'appDescription');
            $appDescription->value = $request->appDescription;
            $appDescription->update();
        }

        if (config('app.tags') !== $request->appTags) {
            $appTags        = Options::firstWhere('key', 'appTags');
            $appTags->value = $request->appTags;
            $appTags->update();
        }

        if ($request->hasFile('appLogo')) {
            $path = $request->file('appLogo')->storeAs(
                'assets/img',
                'logo.png',
                'assets'
            );
            $appLogo        = Options::firstWhere('key', 'appLogo');
            $appLogo->value = '/' . $path;
            $appLogo->update();
        }

        if ($request->hasFile('appSmLogo')) {
            $path = $request->file('appSmLogo')->storeAs(
                'assets/img',
                'logo-sm.png',
                'assets'
            );
            $appSmLogo        = Options::firstWhere('key', 'appSmLogo');
            $appSmLogo->value = '/' . $path;
            $appSmLogo->update();
        }

        if ($request->hasFile('appFavicon')) {
            $path = $request->file('appFavicon')->storeAs(
                'assets/img',
                'favicon.ico',
                'assets'
            );
            $appFavicon        = Options::firstWhere('key', 'appFavicon');
            $appFavicon->value = '/' . $path;
            $appFavicon->update();
        }

        $loginWithGoogle        = Options::firstWhere('key', 'loginWithGoogle');
        $loginWithGoogle->value = $request->loginWithGoogle == 'on' ? 1 : 0;
        $loginWithGoogle->update();

        if (config('services.google.client_id') !== $request->googleClientId) {
            $googleClientId        = Options::firstWhere('key', 'googleClientId');
            $googleClientId->value = $request->googleClientId;
            $googleClientId->update();
        }

        if (config('services.google.client_secret') !== $request->googleClientSecret) {
            $googleClientSecret        = Options::firstWhere('key', 'googleClientSecret');
            $googleClientSecret->value = $request->googleClientSecret;
            $googleClientSecret->update();
        }

        if (config('services.google.redirect') !== $request->googleClientRedirect) {
            $googleClientRedirect        = Options::firstWhere('key', 'googleClientRedirect');
            $googleClientRedirect->value = $request->googleClientRedirect;
            $googleClientRedirect->update();
        }

        $loginWithDiscord        = Options::firstWhere('key', 'loginWithDiscord');
        $loginWithDiscord->value = $request->loginWithDiscord == 'on' ? 1 : 0;
        $loginWithDiscord->update();

        if (config('services.discord.client_id') !== $request->discordClientId) {
            $discordClientId        = Options::firstWhere('key', 'discordClientId');
            $discordClientId->value = $request->discordClientId;
            $discordClientId->update();
        }

        if (config('services.discord.client_secret') !== $request->discordClientSecret) {
            $discordClientSecret        = Options::firstWhere('key', 'discordClientSecret');
            $discordClientSecret->value = $request->discordClientSecret;
            $discordClientSecret->update();
        }

        if (config('services.discord.redirect') !== $request->discordClientRedirect) {
            $discordClientRedirect        = Options::firstWhere('key', 'discordClientRedirect');
            $discordClientRedirect->value = $request->discordClientRedirect;
            $discordClientRedirect->update();
        }



        $this->updateOrCreateOption("active_authentication", $request->active_authentication);
        $this->updateOrCreateOption("OTPtype", $request->OTPtype);

        $this->updateOrCreateOption("require_meli_authentication", $request->require_meli_authentication);
        $this->updateOrCreateOption("require_bankCart_authentication", $request->require_bankCart_authentication);
        $this->updateOrCreateOption("require_bankAccountNumber_authentication", $request->require_bankAccountNumber_authentication);
        $this->updateOrCreateOption("require_bankName_authentication", $request->require_bankName_authentication);
        $this->updateOrCreateOption("require_bankSheba_authentication", $request->require_bankSheba_authentication);
        $this->updateOrCreateOption("require_meliPic_authentication", $request->require_meliPic_authentication);
        $this->updateOrCreateOption("require_selfiPic_authentication", $request->require_selfiPic_authentication);


        //search_console_meta
        $this->updateOrCreateOption("search_console_meta", $request->search_console_meta);

        //analytics_meta
        $this->updateOrCreateOption("analytics_meta", $request->analytics_meta);



        //deactivate_system
        $this->updateOrCreateOption("deactivate_system", $request->deactivate_system);


        //cansel_time_range_offline
        $this->updateOrCreateOption("cansel_time_range_offline", $request->cansel_time_range_offline);

        //cansel_time_range_online
        $this->updateOrCreateOption("cansel_time_range_online", $request->cansel_time_range_online);
        //cansel_site_porsanot
        $this->updateOrCreateOption("cansel_site_porsant", $request->cansel_site_porsant);



        $this->storeVIPSettings($request);







        $smtp_server        = Options::firstWhere('key', 'smtp_server');
        $smtp_server->value = $request->smtp_server;
        $smtp_server->update();



        //
        //
        //Username:	mail@atorit.ivahid.com
        //Password:	963963@#Sd
        //POP/IMAP Server:	mail.atorit.ivahid.com
        //SMTP Server:	mail.atorit.ivahid.com port 587


        $smtp_user        = Options::firstWhere('key', 'smtp_user');
        $smtp_user->value = $request->smtp_user;
        $smtp_user->update();

        $smtp_pass        = Options::firstWhere('key', 'smtp_pass');
        $smtp_pass->value = $request->smtp_pass;
        $smtp_pass->update();





        $loginWithFacebook        = Options::firstWhere('key', 'loginWithFacebook');
        $loginWithFacebook->value = $request->loginWithFacebook == 'on' ? 1 : 0;
        $loginWithFacebook->update();




        $loginWithFacebook->value = $request->loginWithFacebook == 'on' ? 1 : 0;


        if ($request->filled('gateway')) {
            $gateway        = Options::firstWhere('key', 'gateway');
            $defaultSettings = json_decode($gateway->value, true);
            $userSettings = $request->get('gateway');
            $mergedSettings = array_merge_override($defaultSettings, $userSettings);
            $gateway->value = json_encode($mergedSettings);
            $gateway->update();
        }





        if (config('services.facebook.client_id') !== $request->facebookClientId) {
            $facebookClientId        = Options::firstWhere('key', 'facebookClientId');
            $facebookClientId->value = $request->facebookClientId;
            $facebookClientId->update();
        }

        if (config('services.facebook.client_secret') !== $request->facebookClientSecret) {
            $facebookClientSecret        = Options::firstWhere('key', 'facebookClientSecret');
            $facebookClientSecret->value = $request->facebookClientSecret;
            $facebookClientSecret->update();
        }

        if (config('services.facebook.redirect') !== $request->facebookClientRedirect) {
            $facebookClientRedirect        = Options::firstWhere('key', 'facebookClientRedirect');
            $facebookClientRedirect->value = $request->facebookClientRedirect;
            $facebookClientRedirect->update();
        }


        $feePercent        = Options::firstWhere('key', 'feePercentage');
        $feePercent->value = $request->feePercent;
        $feePercent->update();

        $cashBack        = Options::firstWhere('key', 'cashBack');
        $cashBack->value = $request->cashBack;
        $cashBack->update();

        $useCoupons        = Options::firstWhere('key', 'useCoupons');
        $useCoupons->value = $request->useCoupons == 'on' ? 1 : 0;
        $useCoupons->update();

        $socials        = Options::firstWhere('key', 'socials');
        $socials->value = json_encode(is_null($request->socials) ? [] : array_values($request->socials));
        $socials->update();

        $commentsConfirm        = Options::firstWhere('key', 'commentsAutoConfirm');
        $commentsConfirm->value = ($request->commentsAutoConfirm == 'on');
        $commentsConfirm->update();


        $commentsActivate = $request->commentsActivate == 'on' ? 0 : 1;
        $this->updateOrCreateOption("commentsActivate", $commentsActivate);

        foreach ([
            'antiSpamCommentsMax', 'antiSpamCommentsDecay', 'antiSpamPostsMax', 'antiSpamPostsDecay',
            'antiSpamMessagesMinuteMax', 'antiSpamMessagesHourMax', 'antiSpamFollowsMax', 'antiSpamFollowsDecay',
            'antiSpamBlockMinutes',
            'antiSpamCommentsDuplicate', 'antiSpamPostsDuplicate', 'antiSpamMessagesDuplicate', 'antiSpamFollowsDuplicate',
        ] as $antiSpamOption) {
            $value = str_ends_with($antiSpamOption, 'Duplicate') ? ($request->get($antiSpamOption) === 'on' ? 1 : 0) : $request->get($antiSpamOption);
            $this->updateOrCreateOption($antiSpamOption, $value);
        }


        /*    $commentsActivate = Options::firstWhere('key','commentsActivate');
            dd($commentsActivate);
            $commentsActivate->value = ($request->commentsActivate == 'on');
            $commentsActivate->update();*/

        //Cache new configs
        Artisan::call('config:cache');

        return $results;
    }


    protected function updateOrCreateOption($key, $value)
    {
        $value = convert2english($value);

        $option = Options::where('key', $key)->first();

        if ($option !== null) {
            $option->update(['value' => $value]);
        } else {
            $option = Options::create([
                'key'   => $key,
                'value' => $value,
            ]);
        }

        return $option;
    }

    private function fetchVIPOptions(): array
    {
        $res = [
            'RegularTypes'                  => json_decode(optional(Options::firstWhere('key', 'RegularTypes'))->value, true),
            'VipTypes'                      => json_decode(optional(Options::firstWhere('key', 'VipTypes'))->value, true),
            'regularCapacity'               => optional(Options::firstWhere('key', 'regularCapacity'))->value,
            'VIPCapacity'                   => optional(Options::firstWhere('key', 'VIPCapacity'))->value,
            'VIPEliminationCapacity'        => optional(Options::firstWhere('key', 'VIPEliminationCapacity'))->value,
            'VIPGroupCapacity'              => optional(Options::firstWhere('key', 'VIPGroupCapacity'))->value,
            'VIPLeagueCapacity'             => optional(Options::firstWhere('key', 'VIPLeagueCapacity'))->value,
            'regularEntryPrice'             => optional(Options::firstWhere('key', 'regularEntryPrice'))->value,
            'VIPEntryPrice'                 => optional(Options::firstWhere('key', 'VIPEntryPrice'))->value,
            'regularMaxAwards'              => optional(Options::firstWhere('key', 'regularMaxAwards'))->value,
            'VIPMaxAwards'              => optional(Options::firstWhere('key', 'VIPMaxAwards'))->value,
            'vipMaxMonthlyCompetitions'     => optional(Options::firstWhere('key', 'vipMaxMonthlyCompetitions'))->value,
            'regularMaxMonthlyCompetitions' => optional(Options::firstWhere('key', 'regularMaxMonthlyCompetitions'))->value,
            'regularCommission'             => optional(Options::firstWhere('key', 'regularCommission'))->value,
            'SMSCommission'             => optional(Options::firstWhere('key', 'SMSCommission'))->value,
            'vipCommission'                 => optional(Options::firstWhere('key', 'vipCommission'))->value,
        ];
        return  $res;
    }

    private function storeVIPSettings(Request $request)
    {
        $this->updateOrCreateOption("RegularTypes", json_encode($request->RegularTypes));
        $this->updateOrCreateOption("VipTypes", json_encode($request->VipTypes));
        $this->updateOrCreateOption("regularCapacity", $request->regularCapacity);
        $this->updateOrCreateOption("VIPCapacity", $request->VIPCapacity);
        $this->updateOrCreateOption("VIPEliminationCapacity", $request->VIPEliminationCapacity);
        $this->updateOrCreateOption("VIPGroupCapacity", $request->VIPGroupCapacity);
        $this->updateOrCreateOption("VIPLeagueCapacity", $request->VIPLeagueCapacity);
        $this->updateOrCreateOption("regularEntryPrice", $request->regularEntryPrice);
        $this->updateOrCreateOption("VIPEntryPrice", $request->VIPEntryPrice);
        $this->updateOrCreateOption("regularMaxAwards", $request->regularMaxAwards);
        $this->updateOrCreateOption("VIPMaxAwards", $request->VIPMaxAwards);
        $this->updateOrCreateOption("vipMaxMonthlyCompetitions", $request->vipMaxMonthlyCompetitions);
        $this->updateOrCreateOption("regularMaxMonthlyCompetitions", $request->regularMaxMonthlyCompetitions);
        $this->updateOrCreateOption("regularCommission", $request->regularCommission);
        $this->updateOrCreateOption("SMSCommission", $request->SMSCommission);
        $this->updateOrCreateOption("vipCommission", $request->vipCommission);
    }
}

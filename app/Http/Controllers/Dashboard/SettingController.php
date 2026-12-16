<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Console;
use App\Models\Game;
use App\Models\Options;
use App\Models\SmsToken;
use App\Models\User;
use App\Models\UserProfileGame;
use App\Notifications\User\UserIdentifiedNotification;
use App\Rules\Filtering;
use App\Rules\PhoneNumber;
use App\Rules\UniqueNationalCode;
use App\Rules\Username;
use Illuminate\Validation\Rule;
use App\Services\OTPService;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SettingController extends Controller
{
    //Get Authenticated User
    private User  $user;
    private $completion = 0;
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $this->user = Auth::user();
            return $next($request);
        });
    }
    private function isTabComplete($tab)
    {
        $user = $this->user;
        switch ($tab) {
            case 'user':
                return !is_null($user->phone) &&
                    ($user->allow_change_user_name() || !is_null($user->username));
            case 'password':
                return !$user->allow_change_pass();
            case 'games-id':
                return !$user->profileGames->isEmpty();
            case 'authentication':
                return $this->user->identified();
            case 'phone-verify':
                return !is_null($user->phone_verified_at) && !is_null($user->email_verified_at);
            default:
                return true;
        }
    }
    // Settings
    public function settings()
    {

        $games    = Game::all();
        $consoles = Console::all();
        $activeTabs = ['user','password','games-id', 'authentication','phone-verify'];
        // the page always opens on the first tab; later tabs unlock one by one as earlier ones are completed
        $currentTab = 'user';
        foreach ($activeTabs as $key =>$tab)
        {
            if (!$this->isTabComplete($tab))
            {
                // the platform IDs tab is optional: it must not keep the identity tab locked
                if ($tab === 'games-id') {
                    continue;
                }
                $activeTabs = array_slice($activeTabs,0,$key+1);
                break;
            }
            else{
                $this->completion+=20;
            }

        }


        // a redirect may ask for a specific tab (e.g. back to verification after OTP)
        $requestedTab = request('tab') === 'phone-verify' ? 'authentication' : request('tab');
        if ($requestedTab && (in_array($requestedTab, $activeTabs) || in_array($requestedTab, ['user', 'notifications', 'deactivate']))) {
            $currentTab = $requestedTab;
        }

        if ($this->user->country_id != 1) {
            $this->user->country_id = 1;
            $this->user->save();
        }
        $provinces = \App\Models\Province::where('country_id', 1)->orderBy('name')->get();



        $socials = $this->user->socials();

        $profileGames = $this->user->profileGames;



        return view('frontend.dashboard.settings', [
            'user'          => $this->user,
            'activeTabs' => $activeTabs,
            'currentTab' => $currentTab,
            'completion' => $this->completion,
            'provinces'     => $provinces,
            'games'         => $games,
            'consoles'      => $consoles,
            'profileGames'  => $profileGames,
            'activeProfileGames'  => $profileGames?->pluck("console_id")->toArray(),
            'socials'       => $socials,
            'nationalCard'  => $this->user->nationalCard(),
            'selfiePicture' => $this->user->selfiePicture(),
            'bankAccount'   => $this->user->bankAccount(),
            'clubPicture'   => $this->user->clubPicture(),
            'clubZipcode'   => $this->user->clubZipcode(),
            'clubPermit'    => $this->user->clubPermit(),


            "require_meli_authentication"              => Options::query()->firstWhere("key", "require_meli_authentication")->value              ?? 0,
            "require_bankCart_authentication"          => Options::query()->firstWhere("key", "require_bankCart_authentication")->value          ?? 0,
            "require_bankAccountNumber_authentication" => Options::query()->firstWhere("key", "require_bankAccountNumber_authentication")->value ?? 0,
            "require_bankName_authentication"          => Options::query()->firstWhere("key", "require_bankName_authentication")->value          ?? 0,
            "require_bankSheba_authentication"         => Options::query()->firstWhere("key", "require_bankSheba_authentication")->value         ?? 0,
            "require_meliPic_authentication"           => Options::query()->firstWhere("key", "require_meliPic_authentication")->value           ?? 0,
            "require_selfiPic_authentication"          => Options::query()->firstWhere("key", "require_selfiPic_authentication")->value          ?? 0,

        ]);
    }

    // Update Settings
    public function updateSettings(Request $request)
    {
        $validations = [
            'displayName' => ['nullable', 'string', 'max:24', new Filtering()],
            'email' => ['nullable', 'email:rfc,dns', 'regex:/^([a-z0-9\+_\-]+)(\.[a-z0-9\+_\-]+)*@([a-z0-9\-]+\.)+[a-z]{2,6}$/ix'],
            'phone' => ['nullable', 'numeric', new PhoneNumber()],
            'avatar' => ['nullable', 'file', 'max:2048', 'mimes:png,jpg,jpeg,gif,webp'],
            'biography' => ['nullable', 'string', 'max:255', new Filtering()],
            'email_chats' => ['nullable', 'string', 'in:on,off'],
            'email_notifications' => ['nullable', 'string', 'in:on,off'],
            'feed_subscription' => ['nullable', 'string', 'in:on,off'],
            'socials' => ['nullable', 'array'],
            'socials.*' => ['nullable', 'string', 'max:255'],
        ];

        // the settings page posts the account and notification tabs as separate forms
        $isNotificationsForm = $request->get('section') === 'notifications';
        $gameUsername = null;
        $wantChangeUserName = false;

        if (!$request->has('register') && !$isNotificationsForm)
        {
            if (!$this->user->change_state)
            {
                $validations += [
                    'province' => ['nullable', 'integer', 'exists:provinces,id'],
                ];
            }
        if (!$this->user->change_city)
        {
            $validations += [
                'city' => ['nullable', 'integer', 'exists:cities,id'],
            ];
        }
        if (!$this->user->change_gender)
        {
            $validations += [
                'gender' => ['required'],
            ];
        }


        $gameUsername = $request->input('gameUsername');
        if ($gameUsername)
        {
            $validations += [
                'gameid.*' => 'required|exists:games,id',
                'gameUsername.*' => 'required|unique:user_profile_games,account_name',
            ];
        }

        if (!$this->user->hasVerifiedPhone() && $request->filled('phone')) {
            $validations['phone'] = [new PhoneNumber(), Rule::unique('users', 'phone')->ignore($this->user->id)];
        }
        if (!$this->user->hasVerifiedEmail() && $request->filled('email')) {
            $validations['email'] = ['email', 'max:255', Rule::unique('users', 'email')->ignore($this->user->id)];
        }

        // username: a locked field is posted disabled (absent), so only validate it when it was sent
        // and actually differs, or when the account has no username yet
        $wantChangeUserName = false;
        if ($this->user->allow_change_user_name() && $request->exists('username'))
        {
            $newUsername = $request->input('username');
            if (is_null($this->user->username) || $newUsername !== $this->user->username)
            {
                $wantChangeUserName = true;
                $validations['username'] = ['required', 'string', 'max:64', 'min:3', Rule::unique('users', 'username')->ignore($this->user->id), new Username(), new Filtering()];
            }
        }

    }
        $validator = Validator::make($request->all(), $validations);
        if ($validator->fails()) {
            $errors = $validator->messages();
            return back()->withErrors($errors);
        }

        try
        {
            if (!$request->has('register'))
            {
                if ($gameUsername)
                {
                    $gameIds = $request->input('gameid');
                    foreach ($gameIds as $key => $gameId)
                    {
                        UserProfileGame::create([
                            'user_id' => $this->user->id, // شناسه کاربر
                            'console_id' => $gameId,
                            'account_name' => $gameUsername[$key],
                        ]);
                    }
                }
            }
            if (!$request->has('register'))
            {
                if ($wantChangeUserName)
                {
                    $this->user->meta()->UpdateOrCreate(['key' => 'AllowChangeUserName'], ['value' => 0]);
                    $this->user->username = $request->get('username');
                }
            }
            #Update the new Password
            if ($request->has('new_password')) {
                User::whereId(auth()->user()->id)->update([
                    'password' => Hash::make($request->new_password),
                ]);
            }
            //displayName
            if ($request->has('displayName')) {
                $this->user->displayName = $request->get('displayName');
            }

            //email
            // a changed address is unverified until its own OTP confirms it
            if ($request->has('email') && !$this->user->hasVerifiedEmail() && $this->user->email !== $request->get('email')) {
                $this->user->email = $request->get('email');
                $this->user->email_verified_at = null;
            }
            //phone
            if ($request->has('phone') && !$this->user->hasVerifiedPhone() && $this->user->phone !== $request->get('phone')) {
                $this->user->phone = $request->get('phone');
                $this->user->phone_verified_at = null;
            }

            //province
            $this->check_allow_change_state($request);
            //city
            $this->check_allow_change_city($request);
            //        //gender
            $this->check_allow_change_gender($request);
            //        //birthday
            $this->check_allow_change_age($request);
            //        //gender
            if ($request->has('visibility')) {
                $this->user->profile_visibility = $request->get('visibility');
            }
            //avatar
            if ($request->hasFile('avatar') && $request->file('avatar')->isValid()) {
                $media = uploadMedia(@$request->file('avatar'), 'users');
                $this->user->meta()->create(['key' => 'avatar', 'value' => $media->id]);
            }
            //biography
            if ($request->has('biography')) {
                $biography        = $this->user->meta()->firstOrNew(['key' => 'biography']);
                $biography->value = $request->get('biography');
                $biography->save();
            }
            if ($isNotificationsForm) {
            //email_chats Checkbox
            if ($request->get('receive_sms') == 'on') {
                $this->user->meta()->firstOrCreate(['key' => 'receive_sms'], ['value' => 1]);
            } elseif (!is_null($meta = $this->user->meta()->firstWhere(['key' => 'receive_sms']))) {
                $meta->delete();
            }
            //email_chats Checkbox
            if ($request->get('email_chats') == 'on') {
                $this->user->meta()->firstOrCreate(['key' => 'email_chats'], ['value' => 1]);
            } elseif (!is_null($meta = $this->user->meta()->firstWhere(['key' => 'email_chats']))) {
                $meta->delete();
            }
            //email_notifications Checkbox
            if ($request->get('email_notifications') == 'on') {
                $this->user->meta()->firstOrCreate(['key' => 'email_notifications'], ['value' => 1]);
            } elseif (!is_null($meta = $this->user->meta()->firstWhere(['key' => 'email_notifications']))) {
                $meta->delete();
            }
            //feed_subscription Checkbox
            if ($request->get('feed_subscription') == 'on') {
                $this->user->meta()->firstOrCreate(['key' => 'feed_subscription'], ['value' => 1]);
            } elseif (!is_null($meta = $this->user->meta()->firstWhere(['key' => 'feed_subscription']))) {
                $meta->delete();
            }
            }
            //User On Social media's
            if ($request->has('socials')) {
                $input   = collect($request->get('socials'));
                $options = collect(json_decode(Options::firstWhere('key', 'socials')->value));
                $socials = $options->filter(function ($option) use ($input) {
                    return !is_null($input->get($option->id));
                })->map(function ($option) use ($input) {
                    return [
                        'on'       => $option->id,
                        'username' => Str::lower($input->get($option->id)),
                    ];
                })->values()->toArray();
                $this->user->socials = $socials;
            }
            $this->user->save();
            $redirectUrl = request()->query('redirect'); // Get the value of the 'redirect' query parameter

            if ($redirectUrl){
                return Redirect::to($redirectUrl);

            }
            return Redirect::route('dashboard.settings')->with('success', 'با موفقیت ویرایش شد');

        }
        catch (Exception $exception){

            Log::channel('debug')->error('Error: ' . $exception->getMessage(), [
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);

            return Redirect::route('dashboard.settings')->with('error', 'خطا در ثبت ');

        }


    }

    // Update Settings
    public function updateUsernameGames(Request $request)
    {
        $gameIds      = $request->input('gameid', []);
        $gameUsername = $request->input('gameUsername', []);

        $validations = [
            'gameid.*'   => ['required', new Filtering()],
            'gameUsername.*' => 'required',
        ];
        $validator = Validator::make($request->all(), $validations);
        if ($validator->fails()) {
            $errors = $validator->messages();
            return back()->withErrors($errors);
        }


        $errorAccount = [];

        DB::transaction(function () use ($gameIds, $gameUsername, &$errorAccount) {
            if ($gameIds) {
                UserProfileGame::where('user_id', $this->user->id)->delete();
            }

            // a user may keep several accounts on one platform; only an identical platform + ID pair is a repeat
            $seen = [];
            foreach ($gameIds as $key => $consoleID) {
                $account_name = $gameUsername[$key];
                $pair         = (int) $consoleID . '|' . $account_name;
                if (isset($seen[$pair])) {
                    continue;
                }
                $seen[$pair] = true;

                if ($this->isGameIDDuplicate($account_name, $consoleID)) {
                    $errorAccount[] = "آی دی  $account_name   قبلا ثبت شده";
                } else {
                    UserProfileGame::create([
                        'user_id'      => $this->user->id,
                        'console_id'   => (int)$consoleID,
                        'account_name' => $account_name,
                    ]);
                }
            }
        });


        if ($errorAccount) {
            return redirect()->route('dashboard.settings')->withErrors($errorAccount);
        }

        return redirect()->route('dashboard.settings')->with('success', 'اکانت های بازی با موفقیت ذخیره شد');
    }

    public function identify(Request $request)
    {
        $require_meli_authentication              = Options::query()->firstWhere("key", "require_meli_authentication")->value              ?? 0;
        $require_bankCart_authentication          = Options::query()->firstWhere("key", "require_bankCart_authentication")->value          ?? 0;
        $require_bankAccountNumber_authentication = Options::query()->firstWhere("key", "require_bankAccountNumber_authentication")->value ?? 0;
        $require_bankName_authentication          = Options::query()->firstWhere("key", "require_bankName_authentication")->value          ?? 0;
        $require_bankSheba_authentication         = Options::query()->firstWhere("key", "require_bankSheba_authentication")->value         ?? 0;
        $require_meliPic_authentication           = Options::query()->firstWhere("key", "require_meliPic_authentication")->value           ?? 0;
        $require_selfiPic_authentication          = Options::query()->firstWhere("key", "require_selfiPic_authentication")->value          ?? 0;

        $require_meli_authentication              = $require_meli_authentication              == 1 ? "required" : "nullable";
        $require_bankCart_authentication          = $require_bankCart_authentication          == 1 ? "required" : "nullable";
        $require_bankAccountNumber_authentication = $require_bankAccountNumber_authentication == 1 ? "required" : "nullable";
        $require_bankName_authentication          = $require_bankName_authentication          == 1 ? "required" : "nullable";
        $require_bankSheba_authentication         = $require_bankSheba_authentication         == 1 ? "required" : "nullable";
        $require_meliPic_authentication           = $require_meliPic_authentication           == 1 ? "required" : "nullable";
        $require_selfiPic_authentication          = $require_selfiPic_authentication          == 1 ? "required" : "nullable";



        if ($this->user->identified()) {
            $require_meli_authentication              = "nullable";
            $require_bankCart_authentication          = "nullable";
            $require_bankAccountNumber_authentication = "nullable";
            $require_bankName_authentication          = "nullable";
            $require_bankSheba_authentication         = "nullable";
            $require_meliPic_authentication           = "nullable";
            $require_selfiPic_authentication          = "nullable";
        }



        // An already-approved document must not be requested again (e.g. when only the bank card was rejected)
        if (optional($this->user->nationalCard())->status == 1) {
            $require_meliPic_authentication = "nullable";
        }
        if (optional($this->user->selfiePicture())->status == 1) {
            $require_selfiPic_authentication = "nullable";
        }

        // An approved bank account is locked in the form, together with the card number once it has one
        $bankApproved = optional($this->user->bankAccount())->status == 1;
        $cardLocked   = $bankApproved && filled($this->user->cart_number);
        if ($bankApproved) {
            $require_bankAccountNumber_authentication = "nullable";
            $require_bankName_authentication          = "nullable";
            $require_bankSheba_authentication         = "nullable";
        }
        if ($cardLocked) {
            $require_bankCart_authentication = "nullable";
        }

        if (!$this->user->identified() && !$this->user->hasVerifiedPhone()) {
            return redirect()->back()->withErrors(['phone' => 'برای ارسال مدارک ابتدا شماره موبایل خود را تایید کنید'])->withInput();
        }

        foreach (['nationalCard', 'selfiePicture', 'clubPicture', 'clubZipcode', 'clubPermit'] as $field) {
            $file = $request->file($field);
            if ($file && !$file->isValid()) {
                return redirect()->back()->withErrors([$field => 'بارگذاری تصویر انجام نشد؛ حجم فایل نباید بیشتر از ۵ مگابایت باشد'])->withInput();
            }
        }

        if ($request->filled('code_melli')) {
            $request->merge(['code_melli' => convert2english($request->input('code_melli'))]);
        }
        // an identified account's code is locked and never saved again
        $uniqueCodeMelli = $this->user->identified() ? [] : [new UniqueNationalCode($this->user->id)];

        try {
            $persian = ['required', 'string', 'max:255', 'regex:/^[\x{0600}-\x{06FF}\x{200C}\s]+$/u'];
            $request->validate([
                'first_name'    => $persian,
                'last_name'     => $persian,
                'code_melli'    => [$require_meli_authentication, 'string', 'max:10', 'min:10', ...$uniqueCodeMelli],
                'cart_number'   => [$require_bankCart_authentication, 'string', /*'max:16', 'min:16'*/],
                'nationalCard'  => [$require_meliPic_authentication, 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
                'selfiePicture' => [$require_selfiPic_authentication, 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
                'bank_name'     => [$require_bankName_authentication, 'string', 'max:32'],
                'bank_account'  => [$require_bankAccountNumber_authentication, 'numeric', /*'digits_between:30,35'*/],
                'bank_iban'     => [$require_bankSheba_authentication, 'numeric', /*'digits_between:15,32'*/],

                'clubPicture' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
                'clubZipcode' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
                'clubPermit'  => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            ], [
                'first_name.regex' => 'نام باید به فارسی وارد شود',
                'last_name.regex'  => 'نام خانوادگی باید به فارسی وارد شود',
                'nationalCard.max'  => 'حجم تصویر کارت ملی نباید بیشتر از ۵ مگابایت باشد',
                'selfiePicture.max' => 'حجم تصویر سلفی نباید بیشتر از ۵ مگابایت باشد',
                'clubPicture.max'   => 'حجم تصویر نباید بیشتر از ۵ مگابایت باشد',
                'clubZipcode.max'   => 'حجم تصویر نباید بیشتر از ۵ مگابایت باشد',
                'clubPermit.max'    => 'حجم تصویر نباید بیشتر از ۵ مگابایت باشد',
                'nationalCard.mimes'  => 'تصویر کارت ملی باید با فرمت jpg یا png باشد',
                'selfiePicture.mimes' => 'تصویر سلفی باید با فرمت jpg یا png باشد',
            ]);

            if (!$this->user->identified()) {
                DB::transaction(function () use ($request, $bankApproved, $cardLocked) {
                    // Real Name
                    $this->user->fname       = $request->get('first_name');
                    $this->user->lname       = $request->get('last_name');
                    $this->user->code_melli  = $request->get('code_melli');
                    if (!$cardLocked) {
                        $this->user->cart_number = $request->get('cart_number');
                    }

                    // Upload Documents
                    if (optional($this->user->nationalCard())->status != 1) {
                        $this->uploadDocument($request, 'nationalCard');
                    }
                    if (optional($this->user->selfiePicture())->status != 1) {
                        $this->uploadDocument($request, 'selfiePicture');
                    }
                    $this->uploadDocument($request, 'clubPicture');
                    $this->uploadDocument($request, 'clubZipcode');
                    $this->uploadDocument($request, 'clubPermit');

                    // Bank Account
                    if (!$bankApproved && $request->filled(['bank_iban', 'bank_account'])) {
                        $bankData = [
                            'name'           => $request->get('bank_name'),
                            'iban'           => "IR" . preg_replace('/^IR/i', '', trim($request->get('bank_iban'))),
                            'account_number' => $request->get('bank_account'),
                        ];
                        // An approved account is locked; otherwise the pending/rejected one is replaced and sent for review again
                        $card = $this->user->cards()->where('status', '!=', 1)->latest()->first();
                        if ($card) {
                            $card->fill($bankData);
                            $card->status = 0;
                            $card->save();
                        } elseif (!$this->user->cards()->where($bankData)->exists()) {
                            $this->user->cards()->create($bankData);
                        }
                    }

                    $this->user->save();
                });

                // A failing SMS gateway must not break (or roll back) the identity submission
                try {
                    $adminUsers           = getAdminUsers();
                    $adminUsersCollection = \App\Models\User::whereIn('id', array_column($adminUsers, 'id'))->get();
                    Notification::send($adminUsersCollection, new UserIdentifiedNotification($this->user));
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            return Redirect::route('dashboard.settings')->with('success', 'مدارک با موفقیت ارسال شد');
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }
    }

    // Identify Accounts
    public function identifyOld(Request $request)
    {
        $request->validate([
            'first_name'    => ['required', 'string', 'max:255'],
            'last_name'     => ['required', 'string', 'max:255'],
            'code_melli'    => ['required', 'string', 'max:10', 'min:10'],
            'nationalCard'  => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:4096'],
            'selfiePicture' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:4096'],
            'bank_name'     => ['required_with:bank_account', 'string', 'max:32'],
            'bank_account'  => ['required_with:bank_iban', 'numeric', 'digits_between:30,35'],
            'bank_iban'     => ['required_with:bank_account', 'numeric', 'digits_between:15,32'],
            'clubPicture'   => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:4096'],
            'clubZipcode'   => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:4096'],
            'clubPermit'    => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:4096'],
        ]);



        if (!$this->user->identified()) {
            DB::transaction(function () use ($request) {
                //Real Name
                $this->user->fname       = $request->get('first_name');
                $this->user->lname       = $request->get('last_name');
                $this->user->code_melli  = $request->get('code_melli');
                $this->user->cart_number = $request->get('cart_number');

                //Upload Documents
                $this->uploadDocument($request, 'nationalCard');
                $this->uploadDocument($request, 'selfiePicture');
                $this->uploadDocument($request, 'clubPicture');
                $this->uploadDocument($request, 'clubZipcode');
                $this->uploadDocument($request, 'clubPermit');

                //Bank Account
                if ($request->filled(['bank_iban', 'bank_account'])) {
                    $this->user->cards()->firstOrCreate([
                        'name'           => $request->get('bank_name'),
                        'iban'           => "IR" . $request->get('bank_iban'),
                        'account_number' => $request->get('bank_account'),
                    ]);
                }

                $this->user->save();
            });
        }

        return Redirect::route('dashboard.settings')->with('success', 'مدارک با موفقیت ارسال شد');
    }

    //Private File Uploads
    private function uploadDocument($request, $file_id)
    {
        if ($request->hasFile($file_id)) {
            $userId = $this->user->id;
            $folder = "identify/{$userId}";
            $originalFile = $request->file($file_id)->store($folder, "private");
            $hashName  = getFileName($request->file($file_id)->hashName());
            $extension = $request->file($file_id)->getClientOriginalExtension();
            $thumbnail = "{$folder}/{$hashName}-thumbnail.{$extension}";
            $storage = Storage::disk("private");
            createThumbnail(
                $storage->path($originalFile),
                227,
                167,
                $storage->path($thumbnail)
            );

            // ذخیره در دیتابیس
            $this->user->identity()->create([
                'key'   => $file_id,
                'value' => [
                    'original' => $originalFile,
                    'thumb'    => $thumbnail,
                ],
                "created_at" => Carbon::now(),
            ]);
        }
    }



    private function olduploadDocument($request, $file_id)
    {
        if ($request->hasFile($file_id)) {
            $originalFile = $request->file($file_id)->store("{$this->user->id}", "private");
            $hashName     = getFileName($request->file($file_id)->hashName());
            $thumbnail    = "{$this->user->id}/" . $hashName . '-thumbnail.' . $request->file($file_id)->getClientOriginalExtension();
            $storage      = Storage::disk("private");
            createThumbnail($storage->path($originalFile), 227, 167, $storage->path($thumbnail));
            $this->user->identity()->create([
                'key'   => $file_id,
                'value' => [
                        'original' => '/private/' . $originalFile,
                        'thumb'    => '/private/' . $thumbnail,
                ],
                "created_at" => Carbon::now(),
            ]);
        }
    }

    // Reset Password
    public function resetPassword(Request $request)
    {
        // A repeated/double-submitted request carrying the password that was just saved:
        // report success instead of asking for the (now required) current password.
        if (!$this->user->allow_change_pass()
            && !$request->filled('currentPassword')
            && $request->filled('password')
            && Hash::check($request->get('password'), $this->user->password)
        ) {
            return Redirect::route('dashboard.settings')->with('success', 'رمز عبور با موفقیت تغییر کرد');
        }

        $request->validate([
            'currentPassword' => [Rule::requiredIf(!$this->user->allow_change_pass()), 'nullable', 'string'],
            'password'        => ['required', 'string', 'confirmed', 'min:8'],
        ], [
            'currentPassword.required' => 'پسورد فعلی را وارد کنید',
            'password.required'        => 'پسورد جدید را وارد کنید',
            'password.confirmed'       => 'تکرار پسورد جدید با پسورد جدید یکسان نیست',
            'password.min'             => 'پسورد جدید باید حداقل ۸ کاراکتر باشد',
        ]);

        if (!$this->user->allow_change_pass() && $this->check_need_old_pass($request)) {
            return Redirect::route('dashboard.settings')->withErrors(['رمز عبور فعلی صحیح نمیباشد']);
        }


        if ($this->user->update(['password' => Hash::make($request->get('password'))])) {
            if ($this->user->allow_change_pass()) {
                $this->user->meta()->UpdateOrCreate(['key' => 'AllowChangePass'], ['value' => 0]);
            }
            return Redirect::route('dashboard.settings')->with('success', 'رمز عبور با موفقیت تغییر کرد');
        } else {
            return Redirect::route('dashboard.settings')->withErrors(['مشکلی در تغییر رمز عبور رخ داد']);
        }
    }

    private function check_need_old_pass($request)
    {
        return (!Hash::check($request->get('currentPassword'), $this->user->password));
    }

    //Update User Status
    public function updateStatus(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_status' => ['nullable', 'string', 'max:255',new Filtering()],
        ]);
        if ($validator->fails()) {
            return [
                'ok'  => false,
                'err' => $validator->messages()->first(),
            ];
        }
        $update = $this->user->update([
            'status' => $request->get('user_status'),
        ]);
        return [
            'ok' => (bool)$update,
        ];
    }

    // a code that never reached the user must not count towards the resend limit
    private function releaseToken(SmsToken $Sms_Model): void
    {
        $row = $Sms_Model->existing_row;
        if ($row) {
            $row->count > 1 ? $row->decrement('count') : $row->delete();
        }
        Session::forget(OTPService::OTP_TOKEN_SESSION_NAME);
    }

    public function verifyData(Request $request, OTPService $OTPService, SmsToken $Sms_Model)
    {
        $username = $request->input('user_device');
        $looksLikeEmail = filter_var($username, FILTER_VALIDATE_EMAIL);
        $deviceType = $request->input('device_type');
        $is_mobile = $deviceType !== 'email' && !$looksLikeEmail;

        if ($deviceType === 'phone' && $looksLikeEmail) {
            return redirect()->route('dashboard.settings', ['tab' => 'authentication'])->with(['error' => "شماره همراه وارد شده صحیح نمیباشد"]);
        }

        if ($is_mobile) {
            $validator = Validator::make($request->all(), [
                'user_device' => ['required', 'string', 'max:16', 'min:11', new PhoneNumber()],
            ]);
            if ($validator->fails()) {
                return redirect()->route('dashboard.settings', ['tab' => 'authentication'])->with(['error' => "مقدار وارد شده صحیح نمیباشد"]);
            }
            if (User::whereKeyNot($this->user->id)->where('phone', $username)->exists()) {
                return redirect()->route('dashboard.settings', ['tab' => 'authentication'])->with(['error' => "این شماره همراه قبلا ثبت شده است"]);
            }
        } else {
            if (!$looksLikeEmail) {
                return $this->emailVerificationError(is_string($username) ? $username : '', 'ایمیل وارد شده صحیح نمیباشد');
            }
            if (User::withTrashed()->whereKeyNot($this->user->id)->where('email', $username)->exists()) {
                return $this->emailVerificationError($username);
            }
        }

        $OTPService->setDeviceType($OTPService::device_type_email);
        $token = $OTPService->create_token()->getToken();


        if ($is_mobile) {
            $Sms_Model->store_token($username, $token);
            if ($Sms_Model->have_error) {
                return redirect()->route('dashboard.settings', ['tab' => 'authentication'])->with(['error' => $Sms_Model->error_list[0]]);
            }

            try {
                $client = new \IPPanel\Client(config('app.IPPanel_sms_key'));

                if ($client->getCredit() <= 0) {
                    $this->releaseToken($Sms_Model);
                    return redirect()->route('dashboard.settings', ['tab' => 'authentication'])->with(['error' => "خطا در ارسال پیامک"]);
                }

                $messageId = $client->sendPattern(
                    "dbadw8r90z6og1x",    // pattern code
                    "1000300099",        // originator
                    "$username",          // recipient
                    ["code" => $token],   // pattern values
                );
            } catch (\Throwable $e) {
                report($e);
                $this->releaseToken($Sms_Model);
                return redirect()->route('dashboard.settings', ['tab' => 'authentication'])->with(['error' => "ارسال پیامک با مشکل مواجه شد، لطفا دقایقی بعد دوباره تلاش کنید"]);
            }

            if ($messageId && is_int($messageId)) {
                return redirect()->route('dashboard.settings.set.token', ['type' => 'phone'])->with(['success' => 'پیامک برای شما ارسال شد']);
            }
            $this->releaseToken($Sms_Model);
            return redirect()->route('dashboard.settings', ['tab' => 'authentication'])->with(['error' => "خطا در ارسال پیامک"]);
        }

        $Sms_Model->store_token($username, $token);
        if ($Sms_Model->have_error) {
            return redirect()->route('dashboard.settings', ['tab' => 'authentication'])->with(['error' => $Sms_Model->error_list[0]]);
        }

        return $this->sendMail($username, $token, $OTPService);

    }


    public function setToken($DeviceType)
    {
        $session_data  = Session::get(OTPService::OTP_TOKEN_SESSION_NAME);
        $receiver_item = $session_data['user_phone'] ?? '';

        if (!$receiver_item) {
            return redirect()->route('dashboard.settings', ['tab' => 'authentication'])->with(['error' => "درخواست شما منقضی شده مجدد تلاش کنید "]);
        }

        $data['device']       = filter_var($receiver_item, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $data['request_for']  = 'settings';
        $data['countdown']    = 180;
        $data['form_address'] = route('dashboard.settings.token');
        $data['receiver']     = $receiver_item;
        return view('auth.verify-Token', $data)->with('success', 'thank you');
    }


    public function verifyToken(Request $request, SmsToken $Sms_Model, User $user)
    {
        $session_data  = Session::get(OTPService::OTP_TOKEN_SESSION_NAME);
        $receiver_item = $session_data['user_phone'] ?? '';
        $deviceType    = filter_var($receiver_item, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        if (!$receiver_item) {
            // a duplicate submit of an already-accepted code lands here after the session was cleared
            if ($verified = $request->session()->get('settings_verified')) {
                return redirect()->route('dashboard.settings', ['tab' => 'authentication'])->with(['success' => $verified]);
            }
            return redirect()->route('dashboard.settings', ['tab' => 'authentication'])->with(['error' => "درخواست شما منقضی شده مجدد تلاش کنید "]);
        }

        // inputs are laid out left to right, so the digits are already in order
        $otp = implode('', (array) $request->otp);

        if (strlen($otp) !== OTPService::SIZE_OF_TOKEN || !ctype_digit($otp)) {
            return redirect()->route('dashboard.settings.set.token', ['type' => $deviceType])
                ->with(['error' => "لطفا کد تایید را کامل وارد کنید"]);
        }

        $active_token_row = $Sms_Model->check_active_token($receiver_item);

        if (!$active_token_row) {
            return redirect()->route('dashboard.settings', ['tab' => 'authentication'])->with(['error' => "کد تایید منقضی شده است، دوباره درخواست دهید"]);
        }

        if ($otp != $active_token_row->code) {
            return redirect()->route('dashboard.settings.set.token', ['type' => $deviceType])
                ->with(['error' => "کد تایید وارد شده صحیح نمیباشد"]);
        }

        if ($deviceType === 'email') {
            $this->user->email             = $receiver_item;
            $this->user->email_verified_at = Carbon::now();
        } else {
            $this->user->phone             = '0' . ltrim((string) $receiver_item, '0');
            $this->user->phone_verified_at = Carbon::now();
        }
        try {
            $this->user->save();
        } catch (UniqueConstraintViolationException $e) {
            // Another account can claim the address after the verification email was sent.
            if ($deviceType !== 'email' || !Str::contains($e->errorInfo[2] ?? '', ['users_email_unique', 'UNIQUE constraint failed: users.email'])) {
                throw $e;
            }

            $this->user->refresh();
            $request->session()->forget(OTPService::OTP_TOKEN_SESSION_NAME);
            return $this->emailVerificationError($receiver_item);
        }
        $active_token_row->delete();
        $request->session()->forget(OTPService::OTP_TOKEN_SESSION_NAME);

        $message = $deviceType === 'email' ? "ایمیل شما با موفقیت تایید شد" : "شماره همراه شما با موفقیت تایید شد";
        $request->session()->flash('settings_verified', $message);

        return redirect()->route('dashboard.settings', ['tab' => 'authentication'])->with(['success' => $message]);
    }

    private function emailVerificationError(string $email, string $message = 'این ایمیل قبلا ثبت شده است'): RedirectResponse
    {
        return redirect()->route('dashboard.settings', ['tab' => 'authentication'])
            ->withErrors(['verification_email' => $message])
            ->withInput(['verification_email' => $email]);
    }

    public function games()
    {
        $consoles = Console::all();

        $profileGames = $this->user->profileGames;



        $data     = view(
            'frontend.dashboard.usergames',
            [
                'games' => $consoles,
                'user'  => $this->user,
                'activeProfileGames'  => $profileGames?->pluck("console_id")->toArray(),

            ]
        )->render();


        return  response()->json(['success' => $data], 200);
    }

    private function check_allow_change_gender($request)
    {
        if ($request->has('gender')) {
            if (!$this->user->change_gender) {
                if ($this->user->gender != $request->get('gender')) {
                    $this->user->gender        = $request->get('gender');
                    $this->user->change_gender = true;
                }
            }
        }
    }

    private function check_allow_change_age(Request $request)
    {
        if ($request->has('birthday')) {
            if (!$this->user->change_age) {
                $today = Carbon::today();
                $selectedDate = Carbon::createFromTimestamp($request->get('birthday'), date_default_timezone_get())->startOfDay();



                if (
                    $this->user->birthday != $selectedDate->toDateTimeString()
                    && !$selectedDate->equalTo($today)
                ) {
                    $this->user->birthday   = $selectedDate->toDateTimeString();
                    $this->user->change_age = true;
                }
            }
        }



    }

    private function check_allow_change_city(Request $request)
    {
        if ($request->has('city')) {
            if (!$this->user->change_city) {
                if ($this->user->city_id != $request->get('city')) {
                    $this->user->city_id     = $request->get('city');
                    $this->user->change_city = true;
                }
            }
        }
    }

    private function check_allow_change_state(Request $request)
    {
        if ($request->has('province')) {
            if (!$this->user->change_state) {
                if ($this->user->province_id != $request->get('province')) {
                    $this->user->province_id  = $request->get('province');
                    $this->user->change_state = true;
                }
            }
        }
    }


    public function deactivateAccount(Request $request)
    {
        $request->validate([
            'deactivateAccount' => ['required', 'integer'],
        ]);

        $user = $this->user;
        // Log out first: logging out saves the user model, and the account must end up closed
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->deactivateAccount) {
            $user->inactive = 1;
            $user->save();
            $message = 'حساب شما غیرفعال شد. با ورود دوباره، حساب فعال می‌شود.';
        } else {
            $user->delete();
            $message = 'حساب شما حذف شد.';
        }

        // The redirect parameter keeps the login page from bouncing once more and dropping the message
        return Redirect::route('login', ['redirect' => route('dashboard')])->with('success', $message);
    }

    private function isGameIDDuplicate(mixed $account_name, int $consoleID)
    {
        return  UserProfileGame::where([
              'account_name' => $account_name,
              'console_id'   => $consoleID])->count() > 0;
    }

    private function sendMail($username, $token, $OTPService)
    {
        try {
            $email = $username;
            $data  = ['code' => $token, 'name' => auth()->user()->displayName()];
            $res   = Mail::send('mail.otp', $data, function ($message) use ($email) {
                $message->to($email);
                $message->subject(config('app.name') . ' - ' . __('auth.otpEmailSubject'));
            });
            return redirect()->route('dashboard.settings.set.token',
                ['type' => $OTPService->getDeviceType()])->with(['success' => 'ایمیل تاییدیه برای شما ارسال شد']);
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('dashboard.settings', ['tab' => 'authentication'])->with(['error' => "خطا در ارسال ایمیل تاییدیه"]);
        }

    }
}

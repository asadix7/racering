<?php

namespace App\Http\Controllers\api\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

use App\Models\Console;
use App\Models\Game;
use App\Models\Options;
use App\Models\SmsToken;
use App\Models\User;
use App\Models\UserProfileGame;
use App\Notifications\User\UserIdentifiedNotification;
use App\Rules\Filtering;
use App\Rules\PhoneNumber;
use App\Rules\Username;
use App\Services\OTPService;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SettingController extends Controller
{

    private $completion = 0;
private User $user;

    public function __construct()
    {
//        $this->middleware('auth:sanctum');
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
    public function index()
    {
        $games    = Game::all();
        $consoles = Console::all();

        $activeTabs = ['user','password','games-id','authentication','phone-verify'];
        $currentTab = 'user';
        $completion = 0;

        foreach ($activeTabs as $key => $tab) {
            if (!$this->isTabComplete($tab)) {
                $activeTabs = array_slice($activeTabs, 0, $key + 1);
                $currentTab = $tab;
                break;
            }
            $completion += 20;
        }

        // Provinces
        $provinces = [];
        if ($this->user->country) {
            $provinces = $this->user->country->provinces;
        }

        // Force default country
        if (!$this->user->country_id) {
            $this->user->country_id = 1;
            $this->user->save();
        }

        $profileGames = $this->user->profileGames;

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $this->user,
                'progress' => [
                    'completion' => $completion,
                    'currentTab' => $currentTab,
                    'activeTabs' => $activeTabs,
                ],
                'games' => $games,
                'consoles' => $consoles,
                'profileGames' => $profileGames,
                'activeProfileGames' => $profileGames?->pluck('console_id')->toArray(),
            'provinces' => $provinces,
            'socials' => $this->user->socials(),
            'documents' => [
        'nationalCard'  => $this->user->nationalCard(),
        'selfiePicture' => $this->user->selfiePicture(),
        'bankAccount'   => $this->user->bankAccount(),
        'clubPicture'   => $this->user->clubPicture(),
        'clubZipcode'   => $this->user->clubZipcode(),
        'clubPermit'    => $this->user->clubPermit(),
    ],
            "require_meli_authentication"              => (int) (Options::query()->firstWhere("key", "require_meli_authentication")->value              ?? 0),
            "require_bankCart_authentication"          => (int) (Options::query()->firstWhere("key", "require_bankCart_authentication")->value          ?? 0),
            "require_bankAccountNumber_authentication" => (int) (Options::query()->firstWhere("key", "require_bankAccountNumber_authentication")->value ?? 0),
            "require_bankName_authentication"          => (int) (Options::query()->firstWhere("key", "require_bankName_authentication")->value          ?? 0),
            "require_bankSheba_authentication"         => (int) (Options::query()->firstWhere("key", "require_bankSheba_authentication")->value         ?? 0),
            "require_meliPic_authentication"           => (int) (Options::query()->firstWhere("key", "require_meliPic_authentication")->value           ?? 0),
            "require_selfiPic_authentication"          => (int) (Options::query()->firstWhere("key", "require_selfiPic_authentication")->value          ?? 0),

        ],
    ]);
}

    // Update Settings
    public function update(Request $request)
    {
        $validations = [
            'displayName' => ['nullable','string','max:24', new Filtering()],
            'email' => ['nullable','email:rfc,dns'],
            'phone' => ['nullable','numeric', new PhoneNumber()],
            'avatar' => ['nullable','file','max:2048','mimes:png,jpg,jpeg,gif,webp'],
            'biography' => ['nullable','string','max:255', new Filtering()],
            'email_chats' => ['nullable','in:on,off'],
            'email_notifications' => ['nullable','in:on,off'],
            'feed_subscription' => ['nullable','in:on,off'],
            'socials' => ['nullable','array'],
            'socials.*' => ['nullable','string','max:255'],
        ];

        if (!$request->has('register')) {
            if (!$this->user->change_state) {
                $validations['province'] = ['nullable','exists:provinces,id'];
            }
            if (!$this->user->change_city) {
                $validations['city'] = ['nullable','exists:cities,id'];
            }
            if (!$this->user->change_gender) {
                $validations['gender'] = ['required'];
            }
        }

        if ($request->filled('gameUsername')) {
            $validations['gameid.*'] = ['required','exists:games,id'];
            $validations['gameUsername.*'] = ['required','unique:user_profile_games,account_name'];
        }

        $wantChangeUserName = false;
        if (in_array($this->user->allow_change_user_name(), [1, null]) &&
            $request->filled('username') &&
            $this->user->username !== $request->username
        ) {
            $wantChangeUserName = true;
            $validations['username'] = ['required','min:3','max:64','unique:users', new Username(), new Filtering()];
        }

        $validator = Validator::make($request->all(), $validations);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::transaction(function () use ($request, $wantChangeUserName) {

            if ($request->filled('gameUsername')) {
                foreach ($request->gameid as $i => $gameId) {
                    UserProfileGame::create([
                        'user_id' => $this->user->id,
                        'console_id' => $gameId,
                        'account_name' => $request->gameUsername[$i],
                    ]);
                }
            }

            if ($wantChangeUserName) {
                $this->user->meta()->updateOrCreate(
                    ['key' => 'AllowChangeUserName'],
                    ['value' => 0]
                );
                $this->user->username = $request->username;
            }

            if ($request->filled('new_password')) {
                $this->user->password = Hash::make($request->new_password);
            }

            $this->user->fill($request->only([
                'displayName','email','phone','profile_visibility'
            ]));

            if ($request->hasFile('avatar')) {
                $media = uploadMedia($request->file('avatar'), 'users');
                $this->user->meta()->updateOrCreate(
                    ['key' => 'avatar'],
                    ['value' => $media->id]
                );
            }

            if ($request->filled('biography')) {
                $this->user->meta()->updateOrCreate(
                    ['key' => 'biography'],
                    ['value' => $request->biography]
                );
            }

            foreach (['receive_sms','email_chats','email_notifications','feed_subscription'] as $meta) {
                if ($request->get($meta) === 'on') {
                    $this->user->meta()->updateOrCreate(['key' => $meta], ['value' => 1]);
                } else {
                    $this->user->meta()->where('key', $meta)->delete();
                }
            }

            if ($request->has('socials')) {
                $options = collect(json_decode(option('socials')));
                $this->user->socials = $options
                    ->filter(fn ($o) => $request->socials[$o->id] ?? null)
                ->map(fn ($o) => [
                    'on' => $o->id,
                    'username' => Str::lower($request->socials[$o->id]),
                ])->values()->toArray();
        }

            $this->user->save();
        });

        return response()->json([
            'success' => true,
            'message' => 'Settings updated successfully',
        ]);
    }

    // Update Settings
    public function updateUsernameGames(Request $request)
    {
        $validations = [
            'gameid' => ['required','array'],
            'gameid.*' => ['required', new Filtering()],
            'gameUsername' => ['required','array'],
            'gameUsername.*' => ['required','string'],
        ];

        $validator = Validator::make($request->all(), $validations);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $gameIds       = array_unique($request->gameid);
        $gameUsernames = $request->gameUsername;

        // Remove old profile games
        UserProfileGame::where('user_id', $this->user->id)->delete();

        $errors = [];
        $created = [];

        foreach ($gameIds as $index => $consoleID) {
            $accountName = $gameUsernames[$index] ?? null;

            if (!$accountName) {
                continue;
            }

            if ($this->isGameIDDuplicate($accountName, $consoleID)) {
                $errors[] = "آی دی {$accountName} قبلا ثبت شده";
                continue;
            }

            $created[] = UserProfileGame::create([
                'user_id'      => $this->user->id,
                'console_id'   => (int) $consoleID,
                'account_name' => $accountName,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Game IDs updated. Duplicate IDs were ignored.',
            'data' => [
                'created' => $created,
                'errors' => $errors,
            ],
        ]);
    }

    public function identify(Request $request)
    {
        // Load requirements
        $rules = [
            'meli'       => option('require_meli_authentication'),
            'bankCard'   => option('require_bankCart_authentication'),
            'bankNumber' => option('require_bankAccountNumber_authentication'),
            'bankName'   => option('require_bankName_authentication'),
            'bankSheba'  => option('require_bankSheba_authentication'),
            'meliPic'    => option('require_meliPic_authentication'),
            'selfiePic'  => option('require_selfiPic_authentication'),
        ];

        // Convert to validation rules
        foreach ($rules as $key => $value) {
            $rules[$key] = $value == 1 ? 'required' : 'nullable';
        }

        // If already identified → nothing required
        if ($this->user->identified()) {
            $rules = array_map(fn () => 'nullable', $rules);
    }

        if ($request->filled('code_melli')) {
            $request->merge(['code_melli' => convert2english($request->input('code_melli'))]);
        }
        // an identified account's code is locked and never saved again
        $uniqueCodeMelli = $this->user->identified() ? [] : [new \App\Rules\UniqueNationalCode($this->user->id)];

        $validator = Validator::make($request->all(), [
            'first_name' => ['required','string','max:255'],
            'last_name'  => ['required','string','max:255'],

            'code_melli'    => [$rules['meli'],'string','size:10', ...$uniqueCodeMelli],
            'cart_number'   => [$rules['bankCard'],'string'],
            'bank_name'     => [$rules['bankName'],'string','max:32'],
            'bank_account'  => [$rules['bankNumber'],'numeric'],
            'bank_iban'     => [$rules['bankSheba'],'numeric'],

            'nationalCard'  => [$rules['meliPic'],'file','mimes:jpg,jpeg,png','max:4096'],
            'selfiePicture' => [$rules['selfiePic'],'file','mimes:jpg,jpeg,png','max:4096'],

            'clubPicture' => ['nullable','file','mimes:jpg,jpeg,png','max:4096'],
            'clubZipcode' => ['nullable','file','mimes:jpg,jpeg,png','max:4096'],
            'clubPermit'  => ['nullable','file','mimes:jpg,jpeg,png','max:4096'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        if (!$this->user->identified()) {
            DB::transaction(function () use ($request) {

                // User identity
                $this->user->update([
                    'fname'       => $request->first_name,
                    'lname'       => $request->last_name,
                    'code_melli'  => $request->code_melli,
                    'cart_number' => $request->cart_number,
                ]);

                // Upload documents
                foreach ([
                             'nationalCard',
                             'selfiePicture',
                             'clubPicture',
                             'clubZipcode',
                             'clubPermit'
                         ] as $doc) {
                    $this->uploadDocument($request, $doc);
                }

                // Bank info
                if ($request->filled(['bank_iban','bank_account'])) {
                    $this->user->cards()->firstOrCreate([
                        'iban' => 'IR' . $request->bank_iban,
                    ], [
                        'name'           => $request->bank_name,
                        'account_number' => $request->bank_account,
                    ]);
                }

                // Notify admins
                $admins = User::whereIn('id', collect(getAdminUsers())->pluck('id'))->get();
                Notification::send($admins, new UserIdentifiedNotification($this->user));
            });
        }

        return response()->json([
            'success' => true,
            'message' => 'Documents submitted successfully',
        ]);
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


    // Reset Password
    public function resetPassword(Request $request)
    {
        $request->validate([
           // 'currentPassword' => ['required','string'],
            'password' => ['required', 'string', 'confirmed', 'min:8'],
        ]);

        if (!$this->user->allow_change_pass() && $this->check_need_old_pass($request)) {
            return Redirect::route('dashboard.settings')->withErrors(['رمز عبور فعلی صحیح نمیباشد']);
        }


        if ($this->user->update(['password' => Hash::make($request->get('password'))])) {
            if ($this->user->allow_change_pass()) {
                $this->user->meta()->UpdateOrCreate(['key' => 'AllowChangePass'], ['value' => 0]);
            }
            return Redirect::route('dashboard.settings')->with('message', 'رمز عبور با موفقیت تغییر کرد');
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

    public function verifyData(Request $request, OTPService $OTPService, SmsToken $Sms_Model)
    {
        $validations['user_device'] = ['required'];
        $username                   = $request->get('user_device');
        $is_mobile                  = false;

        if (!filter_var($username, FILTER_VALIDATE_EMAIL)) {
            $OTPService->setDeviceType($OTPService::device_type_email);
            $is_mobile                  = true;
            $validations['user_device'] = ['required', 'string', 'max:16', 'min:11', new PhoneNumber()];
        } else {
            $OTPService->setDeviceType($OTPService::device_type_email);
            $validations['user_device'] = ['required'];
            $is_mobile                  = false;
        }

        //Validation
        $validator = Validator::make($request->all(), $validations);

        if ($validator->fails()) {
            return redirect()->route('dashboard.settings')->with(['error' => "مقدار وارد شده صحیح نمیباشد"]);
        }

        $token = $OTPService->create_token()->getToken();


        if ($is_mobile) {
            $apiKey = '-OcVHhNApj09whG8b-xo6A-0u8pvDJ6ZZ9Xog3b5Qa4=';
            $client = new \IPPanel\Client($apiKey);
            $Sms_Model->store_token($username, $token);
            if ($Sms_Model->have_error) {
                return redirect()->route('register')->with(['error' => $Sms_Model->error_list[0]]);
            }
            $credit = $client->getCredit();

            if ($credit <= 0) {
                return redirect()->route('dashboard.settings')->with(['error' => "خطا در ارسال پیامک"]);
            }
            $patternValues = [
                "code" => $token,
            ];
            $messageId = $client->sendPattern(
                "dbadw8r90z6og1x",    // pattern code
                "1000300099",    // originator
                "$username",      // recipient
                $patternValues,  // pattern values
            );
            if ($messageId && is_int($messageId)) {
                return redirect()->route('dashboard.settings.set.token', ['type' => $OTPService->getDeviceType()])->with(['success' => 'پیامک برای شما ارسال شد']);
            }
            return redirect()->route('dashboard.settings')->with(['error' => "خطا در ارسال پیامک"]);
        }

        return $this->sendMail($username, $token, $OTPService);

    }


    public function setToken($DeviceType)
    {
        $session_data  = Session::get(OTPService::OTP_TOKEN_SESSION_NAME);
        $receiver_item = $session_data['user_phone'] ?? '';

        if (!$receiver_item) {
            return redirect()->route('dashboard.settings')->with(['error' => "درخواست شما منقضی شده مجدد تلاش کنید "]);
        }

        $data['device']       = $DeviceType;
        $data['countdown']    = 180;
        $data['form_address'] = route('dashboard.settings.verify.token');
        $data['receiver']     = $receiver_item;
        return view('auth.verify-Token', $data)->with('success', 'thank you');
    }


    public function verifyToken(Request $request, SmsToken $Sms_Model, User $user)
    {
        $session_data  = Session::get(OTPService::OTP_TOKEN_SESSION_NAME);
        $receiver_item = $session_data['user_phone'];
        $active_token  = $session_data['token'];

        if (!$receiver_item) {
            return redirect()->route('dashboard.settings')->with(['error' => "درخواست شما منقضی شده مجدد تلاش کنید "]);
        }

        if ($request->otp) {
            $otp = implode('', array_reverse($request->otp));

            $active_token_row = $Sms_Model->check_active_token($receiver_item);


            if (!$active_token_row) {
                return redirect()->route('dashboard.settings')->with(['error' => "درخواست شما منقضی شده مجدد تلاش کنید "]);
            }

            if ($otp != $active_token_row->code) {
                return redirect()->route('dashboard.settings')->with(['error' => "رمز وارد شده صحیح نمیباشد "]);
            }

            $this->user->phone_verified_at = Carbon::now();
            $this->user->save();
            $active_token_row->delete();
            $request->session()->forget(OTPService::OTP_TOKEN_SESSION_NAME);

            if (isLogin()) {
                return redirect()->route('dashboard.settings')->with(['success' => "باموفقیت ثبت شد "]);
            }
        }

        return redirect()->route('dashboard.settings')->with(['error' => "رمز وارد شده صحیح نمیباشد "]);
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

        if ($request->deactivateAccount) {
            $this->user->inactive = 1;
            $this->user->save();
        } else {
            $this->user->delete();
        }

        return Redirect::route('dashboard.settings')->with('message', 'درخواست با موفقیت ثبت شد');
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
        } catch (\Exception $e) {
            return redirect()->route('dashboard.settings')->with(['error' => "خطا در ارسال ایمیل تاییدیه"]);
        }

    }
}

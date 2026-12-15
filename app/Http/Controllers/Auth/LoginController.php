<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SmsToken;
use App\Models\User;
use App\Rules\Filtering;
use App\Rules\Username;
use App\Services\OTPService;
use App\Services\SMSService;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use App\Support\LocalRedirect;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Kavenegar;
use Laravel\Socialite\Facades\Socialite;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public $resendOTPLimit = 180; // per Seconds
    public $validOTPLimit  = 600; // per Seconds

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }
    public function showLoginForm(Request $request)
    {
        // Header/guest login links carry no ?redirect — fall back to the page the user came from
        // (e.g. a competition page) so they return there after logging in.
        if (!$request->filled('redirect')) {
            $previous = url()->previous();
            $path     = parse_url($previous, PHP_URL_PATH) ?: '/';
            $sameHost = parse_url($previous, PHP_URL_HOST) === $request->getHost();
            if ($sameHost && $path !== '/' && !preg_match('#^/(login|register|logout|password)#', $path)) {
                return redirect()->route('login', ['redirect' => $previous]);
            }
        }

        return view('auth.login');
    }

    protected function redirectPath()
    {
        if (Auth::user()->type == 1) {
            return route('admin.home');
        } else {
            return route('dashboard');
        }
    }
    public function login(Request $request)
    {
// ساخت یک کلید یکتا بر اساس IP کاربر یا ایمیل
        $throttleKey = 'login.attempts.' . $request->ip();
        $maxAttempts = 3;
        $login = request()->input('username');
// بررسی اینکه آیا کاربر بیش از حد مجاز تلاش کرده است؟
        $requiresCaptcha = RateLimiter::attempts($throttleKey) >= $maxAttempts;
        $credentials = [
            'remember' => ($request->remember == 'on'),
            'data'     => $login,
        ];

        $validations = [];
// اگر تلاش‌ها زیاد بود، فیلد کپچا را الزامی کن
        if ($requiresCaptcha) {
            $validations['captcha'] = 'required|captcha'; // نام فیلد و رول بستگی به پکیج شما دارد
        }
        if (is_numeric($login)) {
            $credentials['dataType'] = 'phone';
            $validations['phone']    = ['required', 'string', 'max:255'];
            if(!User::where('phone',$login)->exists()){
                // ورود ناموفق: ثبت یک تلاش جدید (با زمان انقضای دلخواه، مثلا ۶۰ ثانیه)
                RateLimiter::hit($throttleKey, 60);
                return app(RegisterController::class)->WithToken($request,new OTPService(new SmsToken(),new SMSService()));

            }
        } elseif (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            $credentials['dataType'] = 'email';
            $validations['email']    = ['required', 'email:rfc,dns', 'max:255'];
            if(!User::where('email',$login)->exists()){
                // ورود ناموفق: ثبت یک تلاش جدید (با زمان انقضای دلخواه، مثلا ۶۰ ثانیه)
                RateLimiter::hit($throttleKey, 60);
                return app(RegisterController::class)->WithToken($request,new OTPService(new SmsToken(),new SMSService()));

            }
        } else {
            $credentials['dataType'] = 'username';
            $validations['username'] = ['required', 'string', 'max:255'];
        }


        //Validation
        $request->request->add([$credentials['dataType'] => $login]);
        $validator = Validator::make($request->all(), $validations);
        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        } else {
            $request->session()->put('credentials', $credentials);
            $redirectUrl = request()->query('redirect'); // Get the value of the 'redirect' query parameter

            return Redirect::route('login.confirm', ['confirmWith' => 'password','redirect'=> $redirectUrl]);
        }
    }
    public function showConfirmLogin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'confirmWith' => ['required', 'string', 'in:password,otp'],
            'device'      => ['required_if:confirmWith,otp', 'string', 'in:phone,email'],
        ]);
        if ($validator->fails() or !$request->session()->has('credentials')) {
            return Redirect::route('login');
        }
        $session = $request->session()->get('credentials');
        $user    = User::firstWhere($session['dataType'], $session['data']);
        $data    = ['user' => $user];
        //Check and Send Code
        if ($request->confirmWith == 'otp') {
            if (is_null($user[$request->device])) {
                return Redirect::route('login');
            }
            $meta = $user->meta()->firstWhere('key', "otp_{$request->device}");
            $code = mt_rand(1000, 9999);
            if (!is_null($meta)) {
                $differenceTime = verta()->timestamp - verta(is_null($meta->updated_at) ? $meta->created_at : $meta->updated_at)->timestamp;
                if ($this->resendOTPLimit <= $differenceTime) {
                    $meta->value = $code;
                    $meta->save();
                    $data['otp_sent']  = $this->sendOTP($user, $request->device, $code);
                    $data['countdown'] = $this->resendOTPLimit;
                } else {
                    $data['countdown'] = $this->resendOTPLimit - $differenceTime;
                }
            } else {
                $meta              = $user->meta()->create(['key' => "otp_{$request->device}", 'value' => $code]);
                $data['otp_sent']  = $this->sendOTP($user, $request->device, $code);
                $data['countdown'] = $this->resendOTPLimit;
            }
        }
        return view('auth.login-confirm', $data)->with('success', 'thank you');
    }
    private function sendOTP(User $user, $device, $code)
    {
        if ($device == "phone") {
            try {
                $sender  = config('kavenegar.sender');
                $message = str_replace('{code}', $code, str_replace(
                    '{app.name}',
                    config('app.name'),
                    str_replace('{name}', $user->displayName(), __('auth.otpSMSText'))
                ));
                Kavenegar::verifyLookup($sender, $user->phone, $message);
                return true;
            } catch (\Kavenegar\Exceptions\ApiException $e) {
                return false;
            }
        } elseif ($device == "email") {
            try {
                $email = $user->email;
                $data  = ['code' => $code, 'name' => $user->displayName()];
                Mail::send('mail.otp', $data, function ($message) use ($email) {
                    $message->to($email);
                    $message->subject(config('app.name') . ' - ' . __('auth.otpEmailSubject'));
                });
                return true;
            } catch (\Exception $e) {
                return false;
            }
        }
    }

    public function confirmLogin(Request $request)
    {
        // ساخت یک کلید یکتا بر اساس IP کاربر یا ایمیل
        $throttleKey = 'login.attempts.' . $request->ip();
        $maxAttempts = 3;
// بررسی اینکه آیا کاربر بیش از حد مجاز تلاش کرده است؟
        $requiresCaptcha = RateLimiter::attempts($throttleKey) >= $maxAttempts;
        $messages = [
            'captcha.captcha'  => 'کد امنیتی اشتباه است',
        ];

        $validator = Validator::make($request->all(), [
            'confirmWith' => ['required', 'string', 'in:password,otp'],
            'device'      => ['required_if:confirmWith,otp', 'string', 'in:phone,email'],
            'otp'         => ['required_without:password', 'array', 'size:4'],
            'otp.*'       => ['required', 'numeric'],
            'password'    => ['required_without:otp', 'string'],
            'captcha'     => [$requiresCaptcha ? 'required' : 'nullable', 'captcha']
        ], $messages); // <--- Pass the messages array here
        // اگر تلاش‌ها زیاد بود، فیلد کپچا را الزامی کن
        if ($requiresCaptcha) {
            $validations['captcha'] = 'required|captcha'; // نام فیلد و رول بستگی به پکیج شما دارد
        }
        if ($validator->fails()) {
            return Redirect::route('login.confirm', $request->only(['confirmWith', 'device']))->withErrors([$validator->messages()->first()]);
        } elseif (!$request->session()->has('credentials')) {
            return Redirect::route('login');
        }
        $session = $request->session()->get('credentials');
        $user    = User::firstWhere($session['dataType'], $session['data']);
        if ($request->confirmWith == 'password') {
            $credentials = [
                $session['dataType'] => $session['data'],
                'password'           => $request->password,
            ];
            if (!User::isLegacyOtpPassword($request->password)
                && Auth::attempt($credentials, $session['remember'])) {
                // Logged In
                $request->session()->forget('credentials');
                $defaultPath = Auth::user()->type == '1' ? route('admin.home') : route('dashboard');
                if ($redirect = LocalRedirect::target($request, $request->query('redirect') ?? $request->input('redirect'))) {
                    return Redirect::to($redirect);
                }
                return redirect()->intended($defaultPath);
            } else {
                //Invalid Password
                RateLimiter::hit($throttleKey, 120);

                return Redirect::route('login.confirm', $request->only(['confirmWith', 'device']))->withErrors([__('auth.password')]);
            }
        } else {
            $code    = collect($request->otp)->sortKeys()->implode('');
            $metaOTP = $user->meta()->firstWhere('key', "otp_{$request->device}");
            if (!is_null($metaOTP->value) && $metaOTP->value == $code) {
                $sendAt   = is_null($metaOTP->updated_at) ? $metaOTP->created_at : $metaOTP->updated_at;
                $timeDiff = verta()->timestamp - verta($sendAt)->timestamp;
                if ($timeDiff > $this->validOTPLimit) {
                    // Code Expired
                    return Redirect::route('login.confirm', $request->only(['confirmWith', 'device']))->withErrors([__('auth.otp_expired')]);
                } else {
                    // the code reached this phone / email, so entering it also verifies it
                    $verifiedColumn = "{$request->device}_verified_at";
                    if (is_null($user->{$verifiedColumn})) {
                        $user->{$verifiedColumn} = now();
                        $user->save();
                    }
                    // Logged In
                    Auth::login($user, $session['remember']);
                    $metaOTP->value = null;
                    $metaOTP->save();
                    $request->session()->forget('credentials');
                    $defaultPath = Auth::user()->type == '1' ? route('admin.home') : route('dashboard');
                    if ($redirect = LocalRedirect::target($request, $request->query('redirect') ?? $request->input('redirect'))) {
                        return Redirect::to($redirect);
                    }
                    return redirect()->intended($defaultPath);
                }
            } else {
                //Invalid OTP
                return Redirect::route('login.confirm', $request->only(['confirmWith', 'device']))->withErrors([__('auth.otp')]);
            }
        }
    }
    protected function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }
    protected function handleGoogleCallback()
    {
        try {
            $user = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            return redirect()->route('login');
        }
        $this->_registerOrLogin($user->getEmail(), [
            'provider'    => 'Google',
            'displayName' => !empty($user->getNickname()) ? $user->getNickname() : $user->getName(),
        ]);
        return redirect()->to($this->redirectPath());
    }
    protected function redirectToFacebook()
    {
        return Socialite::driver('facebook')->redirect();
    }
    protected function handleFacebookCallback()
    {
        try {
            $user = Socialite::driver('facebook')->user();
        } catch (\Exception $e) {
            return redirect()->route('login');
        }
        $this->_registerOrLogin($user->getEmail(), [
            'provider'    => 'Facebook',
            'displayName' => !empty($user->getNickname()) ? $user->getNickname() : $user->getName(),
        ]);
        return redirect()->to($this->redirectPath());
    }
    protected function redirectToDiscord()
    {
        return Socialite::driver('discord')->redirect();
    }
    protected function handleDiscordCallback()
    {
        try {
            $user = Socialite::driver('discord')->user();
        } catch (\Exception $e) {
            return redirect()->route('login');
        }
        $this->_registerOrLogin($user->getEmail(), [
            'provider'    => 'Discord',
            'displayName' => !empty($user->getNickname()) ? $user->getNickname() : $user->getName(),
        ]);
        return redirect()->to($this->redirectPath());
    }
    protected function _registerOrLogin(String $email, array $data, $remember = true)
    {
        $email = Str::lower($email);

        //Make Random Password
        $data['password'] = Hash::make(Str::random(15));

        //Make Random Username
        while (true) {
            $data['username'] = Str::lower(Str::random(10));
            $validator        = Validator::make($data, [
                'username' => ['required', 'string', 'max:255', 'min:3', 'unique:users', new Username(), new Filtering()],
            ]);
            if (!$validator->fails()) {
                break;
            }
        }

        // A deleted account gives its email up to a new one; a deactivated account is reactivated by this login
        $user = User::withTrashed()->firstWhere('email', $email);
        if ($user?->trashed()) {
            abort_if(User::findForRegistration('email', $email), 403);
            $user = null;
        }
        $user ??= User::create(['email' => $email] + $data);

        Auth::login($user, $remember);
    }
}

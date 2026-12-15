<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Options;
use App\Models\PasswordReset;
use App\Models\SmsToken;
use App\Models\User;
use App\Rules\PhoneNumber;
use App\Rules\Filtering;
use App\Rules\Username;
use App\Services\OTPService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Support\LocalRedirect;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use RegistersUsers;

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
    private $resendOTPLimit = 180; // per Seconds

    public const Device_type = ["phone", "email"];


    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');

    }
    protected function redirectPath()
    {
        return route('dashboard');
    }
    /**
     * Get a validator for an incoming registration request.
     *
     * @param  array  $data
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data)
    {
        $collection  = collect($data);
        $validations = [
            'email_phone' => ['required', 'string'],
            'username'    => ['required', 'string', 'min:3', 'max:255', 'unique:users', new Username(), new Filtering()],
            'password'    => ['required', 'string', 'min:8', 'confirmed'],
        ];
        if (is_numeric($collection->get('email_phone'))) {
            $validations['phone'] = ['required', new PhoneNumber(), 'unique:users,phone'];
            $collection->put('phone', $collection->get('email_phone'));
        } else {
            $validations['email'] = ['required', 'email:rfc,dns', 'unique:users,email'];
            $collection->put('email', $collection->get('email_phone'));
        }
        return Validator::make($collection->all(), $validations);
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @param  array  $data
     * @return \App\Models\User
     */
    protected function create(array $data)
    {
        $collection = collect([
            'username'   => $data['username'],
            'password'   => Hash::make($data['password']),
            'country_id' => 1, // Default Country is Iran
        ]);
        if (is_numeric($data['email_phone'])) {
            $collection->put('phone', $data['email_phone']);
        } else {
            $collection->put('email', $data['email_phone']);
        }
        return User::create($collection->toArray());
    }


    public function WithToken(Request $request, OTPService $OTPService)
    {
        $validations['username'] = ['required'];
        $username                = $request->get('username');
        $is_mobile               = false;

        if (!filter_var($username, FILTER_VALIDATE_EMAIL)) {
            $is_mobile               = true;
            $credentials['dataType'] = 'phone';
            $OTPService->setDeviceType($OTPService::device_type_phone);


            $validations['username'] = ['required', 'string', 'max:16', 'min:11', new PhoneNumber()];
        } else {
            $OTPService->setDeviceType($OTPService::device_type_email);
            $credentials['dataType'] = 'email';
            $validations['username'] = ['required'];
            $is_mobile               = false;
        }


        //Validation
        $validator = Validator::make($request->all(), $validations);

        if ($validator->fails()) {
            return $this->redirectToRegisterTab($request)
                ->withErrors($validator)
                ->withInput();
        }

        $res = $OTPService->setReceiverAddress($username)
            ->setToken(generateNDigitRandomNumber(4))
            ->set_for($OTPService::request_for_register)
            ->setCallBackRouteName('auth.register')
            ->set_otp_type(Options::firstWhere('key', 'OTPtype')->value)
            ->handel_OTP();



        if ($res) {
            return redirect()->route('register.verify.token', ['redirect'=>$request->redirect])->with(['success' => 'پیامک برای شما ارسال شد', 'username' => $username]);
        }



        return $this->redirectToRegisterTab($request)
            ->withErrors(['username' => 'خطا در ارسال پیامک'])
            ->withInput();


        // Example 6 digit random number\
    }

    public function VerifyToken(Request $request)
    {
        $request_for   = $request->get('type') ?? "register";
        $session_data  = Session::get(OTPService::OTP_TOKEN_SESSION_NAME);
        $receiver_item = $session_data['user_phone'] ?? '';

        if (!$receiver_item) {
            return redirect()->route('register')->with(['error' => 'درخواست شما منقضی شده مجدد تلاش کنید ']);
        }

        $data['device']      = filter_var($receiver_item, FILTER_VALIDATE_EMAIL) ? self::Device_type[1] : self::Device_type[0];
        $data['countdown']   = $this->resendOTPLimit;
        $data['receiver']    = $receiver_item;
        $data['request_for'] = $request_for;
        $data['errors']      = [$request->session()->get("error")];

        $view = $request_for === 'forget' ? 'auth.verify-Token-v2' : 'auth.verify-Token';

        return view($view, $data)->with('success', 'thank you');
    }


    //  send message from user
    public function SendToken(Request $request, OTPService $OTPService)
    {
        $session_data  = Session::get(OTPService::OTP_TOKEN_SESSION_NAME);
        $receiver_item = $session_data['user_phone'] ?? '';
        $token         = $session_data['token']      ?? '';

        $OTPService->check_session();


        if (empty($session_data)) {
            return redirect()->route('login')->with(['error' => 'درخواست شما منقضی شده مجدد تلاش کنید ']);
        }


        if (!$receiver_item) {
            return redirect()->route('register')->with(['error' => 'درخواست شما منقضی شده مجدد تلاش کنید ']);
        }

        $data['device']        = self::Device_type[0];
        $data['countdown']     = $this->resendOTPLimit;
        $data['receiver']      = $receiver_item;
        $data['sender_number'] = $OTPService->sms_services->get_sender_number();
        // $data['form_address']  = route("register.send_token");
        $data['request_for'] = $session_data['create_for'];
        $data['token']       = $token;

        return view('auth.send_token', $data)->with('success', 'thank you');
    }



    public function ConfirmToken(Request $request, SmsToken $Sms_Model)
    {
        $session_data  = Session::get(OTPService::OTP_TOKEN_SESSION_NAME);
        $receiver_item = $session_data['user_phone'] ?? '';
        $active_token  = $session_data['token']      ?? '';
        $request_for   = $request->get('request_for') == "forget" ?
            OTPService::request_for_forget :
            OTPService::request_for_register;


        $type_of_otp = Options::firstWhere('key', 'OTPtype')->value;


        $active_token_row = $Sms_Model->check_active_token($receiver_item);


        $otp = collect($request->otp ?? [])->sortKeys()->implode('');

        if (!$active_token_row) {
            // return $this->manage_redirect($request_for);
            if (!$active_token || $otp != $active_token) {
                return redirect()->route('dashboard.settings')->with(['error' => "رمز وارد شده صحیح نمیباشد "]);
            }
            $request->session()->forget(OTPService::OTP_TOKEN_SESSION_NAME);
            $user_collection = $this->getExistOrCreateGuestUser($receiver_item, $request_for);
            if (!$user_collection) {
                return $this->redirectBlockedAccount();
            }

            if ($request_for == OTPService::request_for_forget) {
                return $this->redirectToPasswordResetForm($user_collection);
            }

            Auth::loginUsingId($user_collection->id);

            $message = " تکمیل پروفایل و احراز هویت برای شرکت در مسابقات، برگزاری مسابقات و دریافت جوایز الزامیست ";
            if ($user_collection->meta()->where('key', 'profile_wizard_required')->exists()) {
                session(['profile_wizard_redirect' => $request->redirect]);
                return redirect()->route('profile.wizard');
            }
            return $this->redirectAfterRegistration($request->redirect, $message);
        }

        if ($request->otp) {
            if($this->isGetOTP($type_of_otp)){
                $is_correct_token =  $this->handelGetOTPFromUser($active_token_row, $receiver_item);
            }
            else {
                $is_correct_token = ($otp == $active_token_row->code);
            }


            if (!$is_correct_token) {
                if ($request_for == 0) {
                    return redirect()->route('register.verify.token')->with(['error' => "رمز وارد شده صحیح نمیباشد"]);
                } else {
                    return redirect()->route('register.verify.token', ['type' => "forget"])->with(['error' => "رمز وارد شده صحیح نمیباشد"]);
                }
            }

            $user_collection = $this->getExistOrCreateGuestUser($receiver_item, $request_for);

            $active_token_row->delete();
            $request->session()->forget(OTPService::OTP_TOKEN_SESSION_NAME);

            if (!$user_collection) {
                return $this->redirectBlockedAccount();
            }

            if ($request_for == OTPService::request_for_register) {
                Auth::loginUsingId($user_collection->id);
                $message = " تکمیل پروفایل و احراز هویت برای شرکت در مسابقات، برگزاری مسابقات و دریافت جوایز الزامیست ";
                if ($user_collection->meta()->where('key', 'profile_wizard_required')->exists()) {
                    session(['profile_wizard_redirect' => $request->redirect]);
                    return redirect()->route('profile.wizard');
                }
            } else {
                return $this->redirectToPasswordResetForm($user_collection);
            }
            return $this->redirectAfterRegistration($request->redirect, $message);
        }
    }

    private function redirectAfterRegistration(?string $redirectUrl, string $message)
    {
        if ($redirectUrl) {
            if (Route::has($redirectUrl)) {
                return redirect()->route($redirectUrl)->with(['success' => $message]);
            }

            $target = LocalRedirect::target(request(), $redirectUrl);
            if ($target !== null) {
                return redirect()->to($target)->with(['success' => $message]);
            }
        }

        return redirect()->route('onboarding.games')->with(['success' => $message]);
    }




    private function redirect_to_forget($message = 'توکن فعالی برای شما موجود نیست مجددا تلاش کنید')
    {
        return redirect()->route('password.request')->with(['error' => $message]);
    }

    private function redirect_to_register($message = 'توکن فعالی برای شما موجود نیست مجددا تلاش کنید')
    {
        return redirect()->route('register')->with(['error' => $message]);
    }

    private function redirectToRegisterTab(Request $request)
    {
        return redirect()->route('login', array_filter([
            'tab'      => 'register',
            'redirect' => $request->redirect,
        ], static fn ($value) => !is_null($value) && $value !== ''));
    }

    // null: the phone / email belongs to a deleted account that is not allowed to be replaced
    private function getExistOrCreateGuestUser($user_phone, $request_for)
    {
        $is_email = filter_var($user_phone, FILTER_VALIDATE_EMAIL);
        $column = $is_email ? 'email' : 'phone';
        // Password recovery must reach the existing (possibly deactivated) account
        $user_exist_row = $request_for == OTPService::request_for_forget
            ? User::where($column, $user_phone)->first()
            : null;
        $user_exist_row ??= User::findForRegistration($column, $user_phone);

        if ($user_exist_row?->trashed()) {
            return null;
        }

        if ($user_exist_row) {
            $is_email ? $user_exist_row->email_verified_at = Carbon::now() : $user_exist_row->phone_verified_at = Carbon::now();
            $user_exist_row->save();
            return $user_exist_row;
        }

        return  User::create_guest_user($user_phone);
    }

    private function redirectBlockedAccount()
    {
        return redirect()->route('login')->with(['error' => 'حساب شما مسدود شده است ، لطفا با پشتیبانی در تماس باشید .']);
    }

    private function manage_redirect($request_for)
    {
        if ($request_for == 0) {
            return $this->redirect_to_register();
        } else {
            return $this->redirect_to_forget();
        }
    }


    private function isGetOTP($type_of_otp): bool
    {
        return $type_of_otp == OTPService::GET_OTP ;
    }

    private function redirectToPasswordResetForm(User $user)
    {
        PasswordReset::where('user_id', $user->id)->delete();

        $token = Str::random(64);

        $user->resetToken()->create(['token' => $token]);

        return redirect()->route('password.reset', [
            'token' => $token,
            'id' => $user->id,
        ]);
    }

    private function handelGetOTPFromUser($active_token_row, $receiver_item)
    {
        $OTPService =  app()->get(OTPService::class);

        sleep(20);
        $messages          = $OTPService->get_message_list();
        $check_user_number = substr($receiver_item, -10);

        $result_of_list   = $messages->where('from', '+98' . $check_user_number);
        $is_correct_token = false;

        if ($result_of_list->isNotEmpty()) {
            $result_of_list = $result_of_list->sortBy('createdAt', SORT_REGULAR, true);

            foreach ($result_of_list->all() as $row) {
                $message = trim($row->message);
                echo '<br>';
                if ((int) $message == $active_token_row->code) {
                    $is_correct_token = true;
                    break;
                }
            }
        }
        return $is_correct_token;

    }
}

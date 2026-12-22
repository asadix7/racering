<?php

namespace App\Services;

use Carbon\Carbon;
use Exception;
use App\Exceptions\OTPErrors;
use App\Models\SmsToken;
use App\Models\User;
use App\Models\ShortLink;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

use Illuminate\Support\Facades\Session;

class OTPService
{
    public const  device_type_phone              = 1;
    public const  device_type_email              = 0;
    public const  GET_OTP                        = 1;
    public const  SEND_OTP                       = 0;
    public const  request_for_forget             = 1;
    public const  request_for_register           = 0;
    public const  request_for_withdraw           = 2;
    public const  REQUEST_FOR_INVITE_COMPETITION = 3;

    public const  REQUEST_FOR_GIFT_WITHDRAW = 4;



    public const  SIZE_OF_TOKEN              = 4;
    private const Number_of_allow_Sent_Token = 3;

    public const DEVICE_TYPE_NAME = [
        'Email',
        'Phone',
    ];
    private const method_name = [
        'Email' => 'handel_user_with_email',
        'Phone' => 'handel_user_with_phone',
    ];
    public const OTP_TYPE = [
        'Send',
        'Get',
    ];

    private const method_handel_OTP_TYPE = [
        'handel_send_message',
        'handel_get_message',
    ];

    public const OTP_TOKEN_SESSION_NAME = "opt_token";

    public const SESSION_NAMES = [
        self::request_for_register => self::OTP_TOKEN_SESSION_NAME,
        self::request_for_forget => self::OTP_TOKEN_SESSION_NAME,
        self::request_for_withdraw => self::OTP_TOKEN_SESSION_NAME,
        self::REQUEST_FOR_GIFT_WITHDRAW => "gift_withdraw_request",
    ];





    public $device_type;
    public $receiver_address;
    public $call_back_route_name;
    public $otp_type;
    private $token;
    private $request_for;
    private $sms_port;
    /**
     * @var SmsToken
     */
    private $sms_model;
    /**
     * @var SMSService
     */
    public $sms_services;
    /**
     * @var SmsToken|false
     */
    private $existing_row;
    /**
     * @var int|mixed
     */
    private $count_row;


private string $sessionName = "opt_token";

    public function __construct(SmsToken $Sms_Model, SMSService $send_SMS)
    {
        $this->sms_model    = $Sms_Model;
        $this->sms_services = $send_SMS;
    }


    /**
     * @return mixed
     */
    public function getToken()
    {
        return $this->token;
    }

    /**
     * @param  mixed  $token
     */
    public function setToken($token): OTPService
    {
        $this->token = $token;
        return $this;
    }

    /**
     * @return mixed
     */
    public function getDeviceType()
    {
        return $this->device_type;
    }


    public function setDeviceType($device_type): OTPService
    {
        $this->device_type = self::DEVICE_TYPE_NAME[$device_type];
        return $this;
    }


    /**
     * @param  int  $size
     * @return $this
     */
    public function create_token(int $size = self::SIZE_OF_TOKEN): OTPService
    {
        $this->setToken(generateNDigitRandomNumber($size));
        return $this;
    }





    public function set_otp_type($type): OTPService
    {
        $this->otp_type = $type;
        return $this;
    }

    /**
     * @param  mixed  $receiver_address
     */
    public function setReceiverAddress($receiver_address): OTPService
    {
        $this->receiver_address = $receiver_address;
        return $this;
    }

    /**
     * @param  mixed  $call_back_route_name
     */
    public function setCallBackRouteName($call_back_route_name): OTPService
    {
        $this->call_back_route_name = $call_back_route_name;
        return $this;
    }



    public function set_for(int $type): OTPService
    {
        $this->request_for = $type;
        return $this;
    }

    public function check_session()
    {
        $session_data = Session::get($this->sessionName);
        if ($session_data) {
            $session_time = $session_data['exp_time'];

            $startDate = Carbon::now();
            $endDate   = Carbon::parse($session_time);
            if ($endDate < $startDate) {
                Session::forget($this->sessionName);
                return false;
            }

            return true;
        }
    }

    public function get_message_list($page = 1, $limit = 40)
    {
        try {
            $this->setSmsPort();
            [$messages, $paginationInfo] = $this->sms_port->get_received_message($page, $limit);
        } catch (\Exception $e) {
            $this->handleSmsFailure($e);
        }

        return collect($messages);
    }

    /**
     * @param  mixed  $sms_port
     * @return OTPService
     */
    public function setSmsPort(): OTPService
    {
        $this->sms_port = $this->sms_services->setSMSInstance(config('app.IPPanel_sms_key'));
        return $this;
    }




    public function handel_OTP()
    {
        $this->check_token();
        $method_name = OTPService::method_name[$this->device_type];
        return  $this->$method_name();
    }

    /**
     * @return string
     */
    public function getSessionName(): string
    {
        return $this->sessionName;
    }

    /**
     * @param  string  $sessionName
     */
    public function setSessionName(string $sessionName): OTPService
    {
        $this->sessionName = $sessionName;
        return $this;
    }

    public function getRemindTime()
    {
        $session_data = Session::get($this->sessionName);
        if ($session_data) {
            $session_time = $session_data['exp_time'];

            $startDate = Carbon::now();
            $endDate   = Carbon::parse($session_time);
            return (int) $startDate->diffInMinutes($endDate, false);

        }
    }


    /**
     * @return \Illuminate\Http\RedirectResponse
     */
    private function handel_user_with_phone()
    {
        $this->store_token();

        // Incoming SMS mode does not need a provider request at issuance.
        if ((int) $this->otp_type === self::GET_OTP) {
            return $this->handel_type_of_message();
        }

        try {
            $this->setSmsPort();
            $messageId = $this->sms_port->send_code_with_pattern($this->token, $this->receiver_address);
            if (!is_int($messageId) || $messageId <= 0) {
                throw new \RuntimeException('SMS provider did not accept the request.');
            }

            return true;
        } catch (\Exception $e) {
            // Preserve the existing request counter, but remove the failed
            // challenge from the requesting session. Do not log OTPs or contacts.
            Session::forget($this->sessionName);
            $this->handleSmsFailure($e);
        }
    }





    /**
     * @return \Illuminate\Http\RedirectResponse
     */
    private function handel_user_with_email()
    {
        $email = $this->receiver_address;
        $user  = User::firstWhere('email', $email);

        Session::put($this->sessionName, [
            'create_for' => $this->request_for,
            'user_phone' => $email,
            'token'      => $this->token,
            'exp_time'   => Carbon::now()->addMinutes(3),
        ]);

        if ($this->request_for === self::request_for_forget) {
            if (!$user) {
                $this->set_error(__('passwords.user'));
            }

            $user->resetToken()->create(['token' => $this->token]);
            $shortLink = ShortLink::firstOrCreate(['link' => route('password.reset', $this->token) . "?id={$user->id}"], ['code' => null]);
            $link      = route('short.link', $shortLink->code);

            Mail::send('mail.reset_password', ['name' => $user->displayName(), 'link' => $link], function ($message) use ($email) {
                $message->to($email);
                $message->subject(config('app.name') . ' - ' . __('passwords.resetEmailSubject'));
            });

            return back()->with('status', __('passwords.sent'));
        }

        Mail::send('mail.verify_code', ['code' => $this->token], function ($message) use ($email) {
            $message->to($email);
            $message->subject(config('app.name') . ' - ' . __('passwords.otpEmailSubject'));
        });

        return back()->with('status', __('passwords.sent'));
    }


    private function handel_type_of_message()
    {
        $method = self::method_handel_OTP_TYPE[$this->otp_type];
        return $this->$method();
    }

    private function handel_send_message()
    {
        return $this->sms_port->send_code_with_pattern($this->token, $this->receiver_address);
    }

    private function handleSmsFailure(\Exception $exception): never
    {
        Log::warning('OTP SMS provider request failed', [
            'exception_type' => get_class($exception),
            'error_code' => $exception->getCode(),
        ]);

        throw new OTPErrors(
            'در حال حاضر سرویس پیامکی در دسترس نیست. لطفاً کمی بعد دوباره تلاش کنید.',
            $this->call_back_route_name
        );
    }

    private function handel_get_message()
    {
        throw new \Illuminate\Http\Exceptions\HttpResponseException(redirect()->route('register.verify.token'));
    }


    /**
     * @return $this
     * @throws OTPErrors
     */
    public function store_token()
    {
        $this->remove_expired_times()
            ->get_count();

        if (!$this->check_count()) {
            $this->set_error("شما بیشتر از ۳بار درخواست دریافت پیامک داشته ایید ۳ دقیقه صبر کنید ");
        }
        $this->set_session();

        return $this;
    }

    /**
     * @return $this
     */
    private function remove_expired_times()
    {
        SmsToken::where('exp_time', '<', Carbon::now())->delete();
        if (!$this->check_have_time()) {
            $this->existing_row = false;
        }
        return $this;
    }

    public function check_count()
    {
        if ($this->count_row >= self::Number_of_allow_Sent_Token /*&& !$this->exception_numbers()*/) {
            return false;
        } else {
            return $this->create_or_update_token();
        }
    }


    public function get_count()
    {
        $this->existing_row = SmsToken::where('number', $this->receiver_address)->first();
        $this->count_row    = $this->existing_row->count ?? 0;
    }


    private function create_or_update_token()
    {
        $current = Carbon::now();

        if (!$this->existing_row) {
            $this->existing_row = new SmsToken();
        }
        $this->existing_row->code       = $this->token;
        $this->existing_row->count      = $this->count_row + 1;
        $this->existing_row->exp_time   = $current->addMinutes(3);
        $this->existing_row->updated_at = time();
        $this->existing_row->number     = $this->receiver_address;
        return $this->existing_row->save();
    }

    private function check_have_time()
    {
        if ($this->existing_row) {
            $startDate = Carbon::now();
            $endDate   = Carbon::parse($this->existing_row->exp_time);
            if ($endDate >= $startDate) {
                return  true;
            }
        }
        return false;
    }


    private function set_session()
    {
        $value = [
            'create_for' => $this->request_for,
            'user_phone' => $this->receiver_address,
            'token'      => $this->token,
            'exp_time'   => $this->existing_row->exp_time,
        ];

        Session::put($this->sessionName, $value);
    }





    private function check_token()
    {
        if (empty($this->token)) {
            $this->set_error("مقدار توکن درست نیست");
        }
    }
    private function set_error($message = 'خطا در ارسال پیامک')
    {
        throw new OTPErrors($message, $this->call_back_route_name);
    }
}

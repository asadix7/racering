<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ShortLink;
use App\Models\SmsToken;
use App\Models\User;
use App\Rules\PhoneNumber;
use App\Services\OTPService;
use App\Services\SMSService;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class ForgotPasswordController extends Controller
{
    use SendsPasswordResetEmails;



    private $token;
    private $device_type;
    private $sms_model;
    private $sms_services;

    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset emails and
    | includes a trait which assists in sending these notifications from
    | your application to your users. Feel free to explore this trait.
    |
    */
    public function __construct(SmsToken $Sms_Model, SMSService $send_SMS)
    {
        $this->middleware('guest')->except('logout');
        $this->sms_model    = $Sms_Model;
        $this->sms_services = $send_SMS;
    }



    /**
     * @param  mixed  $device_type
     * @return ForgotPasswordController
     */
    public function setDeviceType($device_type)
    {
        $this->device_type = $device_type;
        return $this;
    }



    protected function sendResetLinkEmail(Request $request, OTPService $OTPService)
    {
        // Validation
        $validations = [
            'email_phone' => ['required', 'string'],
        ];

        //Phone
        if (is_numeric($request->get('email_phone'))) {
            $OTPService->setDeviceType($OTPService::device_type_phone);
            $validations['phone'] = ['required', new PhoneNumber(), 'exists:users,phone'];
            $request->request->add(['phone' => $request->get('email_phone')]);
        }
        //Email
        else {
            $OTPService->setDeviceType($OTPService::device_type_email);
            $validations['email'] = ['required', 'email:rfc,dns', 'exists:users,email'];
            $request->request->add(['email' => $request->get('email_phone')]);
        }
        $validator = Validator::make($request->all(), $validations);
        if ($validator->fails()) {
            $errors = $validator->messages();
            return back()->withErrors(['error' => $validator->errors()->first()]);
        }


        $res = $OTPService->setReceiverAddress($request->get('email_phone'))
            ->setToken(generateNDigitRandomNumber(4))
            ->set_for($OTPService::request_for_forget)
            ->setCallBackRouteName('password.request')
            ->set_otp_type(0)
            ->handel_OTP();

        if ($res) {
            return redirect()->route('register.verify.token', ['type' => "forget"])->with(['success' => 'پیامک برای شما ارسال شد']);
        }
    }


    /**
     * @return \Illuminate\Http\RedirectResponse
     */
    private function handel_user_with_email()
    {
        if (is_numeric($request->get('email_phone'))) {
            $user = User::firstWhere('phone', $request->get('email_phone'));
        } else {
            $user = User::firstWhere('email', $request->get('email_phone'));
        }


        $user->resetToken()->create(['token' => $token]);
        $shortLink = ShortLink::firstOrCreate(['link' => route('password.reset', $token) . "?id={$user->id}"], ['code' => null]);
        $link      = route('short.link', $shortLink->code);
        $email     = $request->get('email_phone');
        $data      = [
            'name' => $user->displayName(),
            'link' => $link,
        ];
        Mail::send('mail.reset_password', $data, function ($message) use ($email) {
            $message->to($email);
            $message->subject(config('app.name') . ' - ' . __('passwords.resetEmailSubject'));
        });

        return back()->with('status', __('passwords.sent'));
    }
}

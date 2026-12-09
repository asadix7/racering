<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuthenticatedUserResource;
use App\Models\Options;
use App\Models\SmsToken;
use App\Models\User;
use App\Rules\PhoneNumber;
use App\Services\OTPService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;

class RegisterController extends Controller
{
    private $resendOTPLimit = 180; // seconds
    public const Device_type = ["phone", "email"];

    /**
     * Register user & send OTP.
     */
    public function register(Request $request, OTPService $OTPService)
    {
        $data = $request->all();
        $collection  = collect($data);

        // Validation
        $rules = [
            'email_phone' => ['required', 'string'],
        ];

        if (is_numeric($request->input('email_phone'))) {
            $rules['phone'] = ['required', new PhoneNumber(), $this->identifierIsFree('phone')];
            $collection->put('phone', $collection->get('email_phone'));

        } else {
            $rules['email'] = ['required', 'email:rfc,dns', $this->identifierIsFree('email')];
            $collection->put('email', $collection->get('email_phone'));

        }

        $validator = Validator::make($collection->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation errors',
                'errors'  => $validator->errors()
            ], 422);
        }

        // Send OTP
        $username = $data['email_phone'];
        if (is_numeric($username)) {
            $OTPService->setDeviceType($OTPService::device_type_phone);
        } else {
            $OTPService->setDeviceType($OTPService::device_type_email);
        }

        $res = $OTPService->setReceiverAddress($username)
            ->setToken(generateNDigitRandomNumber(4))
            ->set_for($OTPService::request_for_register)
            ->setCallBackRouteName('auth.register')
            ->set_otp_type(Options::firstWhere('key', 'OTPtype')?->value ?? OTPService::SEND_OTP)
            ->handel_OTP();

        if ($res) {
            return response()->json([
                'status'   => true,
                'message'  => 'کد برای شما ارسال شد',
                'username' => $username
            ]);
        }

        return response()->json([
            'status'  => false,
            'message' => 'خطا در ارسال کد'
        ], 500);
    }

    /**
     * Verify OTP & create user.
     */
    public function verifyOtp(Request $request, SmsToken $Sms_Model)
    {
        $sessionData = $request->session()->get(OTPService::OTP_TOKEN_SESSION_NAME, []);
        $receiver = $sessionData['user_phone'] ?? null;
        $expectedCode = $sessionData['token'] ?? null;
        if (!$receiver || !$expectedCode || empty($sessionData['exp_time'])
            || Carbon::parse($sessionData['exp_time'])->isPast()
            || ($sessionData['create_for'] ?? null) !== OTPService::request_for_register) {
            return response()->json(['status' => false, 'message' => 'OTP session expired'], 400);
        }

        $isEmail = filter_var($receiver, FILTER_VALIDATE_EMAIL);
        $usesIncomingSms = !$isEmail
            && $this->isGetOTP(Options::firstWhere('key', 'OTPtype')?->value ?? OTPService::SEND_OTP);
        $activeToken = $isEmail ? null : $Sms_Model->check_active_token($receiver);

        if (!$isEmail && (!$activeToken || !hash_equals((string) $expectedCode, (string) $activeToken->code))) {
            return response()->json(['status' => false, 'message' => 'No active OTP token'], 400);
        }

        if ($usesIncomingSms) {
            $is_correct_token = $this->handelGetOTPFromUser($activeToken, $receiver);
        } else {
            $validated = $request->validate([
                'otp' => ['required', 'array', 'size:4'],
                'otp.*' => ['required', 'regex:/^[0-9]$/D'],
            ]);
            $is_correct_token = hash_equals((string) $expectedCode, implode('', $validated['otp']));
        }

        if (!$is_correct_token) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid OTP code'
            ], 400);
        }

        $user = $this->getExistOrCreateGuestUser($receiver);
        if ($user->trashed() || $user->isFullyBlocked()) {
            return response()->json(['error' => 'Account is blocked'], 403);
        }

        $token = JWTAuth::fromUser($user);
        $activeToken?->delete();
        $request->session()->forget(OTPService::OTP_TOKEN_SESSION_NAME);

        return response()->json([
            'status'  => true,
            'message' => 'Registration successful',
            'token'   => $token,
            'user'    => new AuthenticatedUserResource($user)
        ]);
    }

    // Like unique:users, but a deactivated or deleted account does not hold on to its phone / email
    private function identifierIsFree(string $column): \Closure
    {
        return function ($attribute, $value, $fail) use ($column) {
            $owner = User::withTrashed()->where($column, $value)->first();
            if ($owner && !$owner->canBeReplacedByNewAccount()) {
                $fail(__('validation.unique', ['attribute' => $column]));
            }
        };
    }

    private function getExistOrCreateGuestUser($user_phone)
    {
        $is_email = filter_var($user_phone, FILTER_VALIDATE_EMAIL);
        $user_exist_row = User::findForRegistration($is_email ? 'email' : 'phone', $user_phone);

        if ($user_exist_row) {
            $is_email ? $user_exist_row->email_verified_at = Carbon::now() : $user_exist_row->phone_verified_at = Carbon::now();
            $user_exist_row->save();
            return $user_exist_row;
        }

        return User::create_guest_user($user_phone);
    }

    private function isGetOTP($type_of_otp): bool
    {
        return $type_of_otp == OTPService::GET_OTP;
    }

    private function handelGetOTPFromUser($active_token_row, $receiver_item)
    {
        $OTPService = app()->get(OTPService::class);

        sleep(2); // keep short for API
        $messages          = $OTPService->get_message_list();
        $check_user_number = substr($receiver_item, -10);

        $result_of_list = $messages->where('from', '+98' . $check_user_number);
        $is_correct_token = false;

        if ($result_of_list->isNotEmpty()) {
            $result_of_list = $result_of_list->sortBy('createdAt', SORT_REGULAR, true);

            foreach ($result_of_list->all() as $row) {
                if ((int) trim($row->message) == $active_token_row->code) {
                    $is_correct_token = true;
                    break;
                }
            }
        }
        return $is_correct_token;
    }
}

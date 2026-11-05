<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Options;
use App\Models\SmsToken;
use App\Models\User;
use App\Rules\PhoneNumber;
use App\Rules\Username;
use App\Services\OTPService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;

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

        if (is_numeric($data['email_phone'])) {
            $rules['phone'] = ['required', new PhoneNumber(), 'unique:users,phone'];
            $collection->put('phone', $collection->get('email_phone'));

        } else {
            $rules['email'] = ['required', 'email:rfc,dns', 'unique:users,email'];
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
            ->set_otp_type(Options::firstWhere('key', 'OTPtype')->value)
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
        $session_data  = Session::get(OTPService::OTP_TOKEN_SESSION_NAME);
        $receiver_item = $session_data['user_phone'] ?? '';
        $active_token  = $session_data['token'] ?? '';

        if (!$receiver_item) {
            return response()->json([
                'status'  => false,
                'message' => 'OTP session expired'
            ], 400);
        }

        $type_of_otp = Options::firstWhere('key', 'OTPtype')->value;
        $active_token_row = $Sms_Model->check_active_token($receiver_item);

        if (!$active_token_row) {
            return response()->json([
                'status'  => false,
                'message' => 'No active OTP token'
            ], 400);
        }

        $otp = implode('', $request->otp ?? []);

        if ($this->isGetOTP($type_of_otp)) {
            $is_correct_token = $this->handelGetOTPFromUser($active_token_row, $receiver_item);
        } else {
            $is_correct_token = ($otp == $active_token_row->code);
        }

        if (!$is_correct_token) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid OTP code'
            ], 400);
        }

        // Create or update user
        $user = $this->getExistOrCreateGuestUser($receiver_item);

        Auth::loginUsingId($user->id);
        $active_token_row->delete();
        $request->session()->forget(OTPService::OTP_TOKEN_SESSION_NAME);

        // Generate API token (Sanctum)
        $token = $user->createToken('API Token')->plainTextToken;

        return response()->json([
            'status'  => true,
            'message' => 'Registration successful',
            'token'   => $token,
            'user'    => $user
        ]);
    }

    private function getExistOrCreateGuestUser($user_phone)
    {
        $is_email = filter_var($user_phone, FILTER_VALIDATE_EMAIL);
        $user_exist_row = User::where($is_email ? 'email' : 'phone', $user_phone)->first();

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

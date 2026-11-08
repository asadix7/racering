<?php

namespace App\Models;

use App\Services\OTPService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Session;

class SmsToken extends Model
{
    private const Number_of_allow_Sent_Token = 3;

    protected $table   = 'sms_token';
    public $timestamps = true;

    public $token;
    public $user_phone;
    public $count_row;
    public $existing_row;
    public $have_error;
    public $create_for;
    public $error_list = [];




    protected $fillable = [
        'number',
        'code',
        'count',
        'exp_time',
        'created_at',
        'updated_at',
    ];


    public function store_token($number, $token)
    {
        $this->token      = $token;
        $this->user_phone = filter_var($number, FILTER_VALIDATE_EMAIL) ? $number : (int) $number;

        $this->remove_expired_times();

        $this->get_count();

        if (!$this->check_count()) {
            $this->have_error    = true;
            $this->error_list[0] = "شما بیشتر از ۳بار درخواست دریافت پیامک داشته ایید ۳ دقیقه صبر کنید ";
        } else {
            $this->set_session();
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
        $this->existing_row = SmsToken::where('number', $this->user_phone)->first();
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
        $this->existing_row->number     = $this->user_phone;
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

    private function remove_expired_times()
    {
        SmsToken::where('exp_time', '<', Carbon::now())->delete();
        if (!$this->check_have_time()) {
            $this->existing_row = false;
        }
    }

    private function set_session()
    {
        $value = [
            'create_for' => $this->create_for,
            'user_phone' => $this->user_phone,
            'token'      => $this->token,
            'exp_time'   => $this->existing_row->exp_time,
        ];

        Session::put(OTPService::OTP_TOKEN_SESSION_NAME, $value);
    }

    /**
     * @param  mixed  $create_for
     */
    public function setCreateFor($create_for): SmsToken
    {
        $this->create_for = $create_for;
        return $this;
    }

    private function exception_numbers()
    {
        if ($this->user_phone == "9374856772") {
            return true;
        }
        return  false;
    }

    public function check_active_token($user_phone)
    {
        $this->remove_expired_times();
        return  $this->get_user_phone_token($user_phone);
    }

    private function get_user_phone_token($user_phone)
    {
        $row = SmsToken::where('number', $user_phone)->first();
        if ($row) {
            return $row;
        }
        return false;
    }
}

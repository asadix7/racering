<?php

namespace App\Rules\api;

use App\Models\Competition\Competition;
use App\Models\Order;
use Illuminate\Contracts\Validation\Rule;

class itsFirstOrder implements Rule
{
    public $user_id;
    public $type;
    private $requested_retries;
    private $competition;

    public function __construct($user_id, $type, $requested_retries = 1, $competition = null)
    {
        $this->user_id = $user_id;
        $this->type = $type;
        $this->requested_retries = $requested_retries;
        $this->competition = $competition;
    }

    public function passes($attribute, $value)
    {

        // اگر نوع درخواست مسابقه نیست، نیازی به چک کردن نیست
        if (!in_array($this->type, ['Competitions'])) {
            return true;
        }

        // گرفتن تعداد ثبت‌نام‌های قبلی
        $previous_orders = Order::where([
            'user_id' => $this->user_id,
            'payed_for' => $this->type,
            'payed_for_id' => $value,
            'status' => 2,
        ])->count();



        // اگر قبلاً ثبت‌نام نکرده، مجاز است
        if ($previous_orders === 0) {
            return true;
        }

        // بررسی سهمیه‌های مجاز
        $chances = Competition::find($value)->retryChances();

        if (is_null($chances)) {
            return false; // اگر سهمیه تعریف نشده، اجازه ثبت‌نام مجدد نداره
        }

        $max_allowed_retries = max(array_keys(json_decode($chances->value, true))) + 2;




        // چک کردن اینکه آیا با این تعداد درخواستی از حد مجاز بیشتر نمیشه
        return ($previous_orders + $this->requested_retries) <= $max_allowed_retries + 1;
    }

    public function message()
    {
        return 'شما به حداکثر تعداد مجاز ثبت‌نام در این مسابقه رسیده‌اید.';
    }
}

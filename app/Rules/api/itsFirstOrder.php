<?php

namespace App\Rules\api;

use App\Models\Competition\Competition;
use App\Models\User;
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
        // از روی شرکت‌کننده‌ها، نه سفارش‌ها: بعد از انصراف ممکن است سفارش «پرداخت‌شده» بماند
        // (بلیط رایگان یا انصراف بدون بازگشت وجه) و نباید جلوی ثبت‌نام مجدد را بگیرد
        $competition = Competition::find($value);
        if (is_null($competition)) {
            return false;
        }

        $previous_participations = $competition->participants()
            ->where('participant_type', (new User)->getMorphClass())
            ->where('participant_id', $this->user_id)
            ->count();

        // اگر قبلاً ثبت‌نام نکرده، مجاز است
        if ($previous_participations === 0) {
            return true;
        }

        // بررسی سهمیه‌های مجاز
        $chances = $competition->retryChances();

        if (is_null($chances)) {
            return false; // اگر سهمیه تعریف نشده، اجازه ثبت‌نام مجدد نداره
        }

        $max_tickets = 1 + count((array) json_decode($chances->value, true));

        // چک کردن اینکه آیا با این تعداد درخواستی از حد مجاز بیشتر نمیشه
        return ($previous_participations + $this->requested_retries) <= $max_tickets;
    }

    public function message()
    {
        return 'شما به حداکثر تعداد مجاز ثبت‌نام در این مسابقه رسیده‌اید.';
    }
}

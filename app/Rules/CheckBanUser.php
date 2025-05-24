<?php

// app/Rules/Restrictions.php

namespace App\Rules;

use App\Models\CompetitionBan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\Rule;

class CheckBanUser implements Rule
{
    public $restrictions;
    protected User $current_user;
    private $message;
    private $competition;

    public function __construct($competition)
    {
        $this->competition = $competition;
    }

    public function passes($attribute, $value)
    {
        $this->current_user = $value;

        if (!$this->current_user) {
            $this->message = " کاربر ارسال نشده است ";
            return false;
        }

        $userDisplayName = $this->current_user->displayName();

        if ($userDisplayName == "کاربرمهمان") {
            $this->message =  "برای شرکت در مسابقه تعیین نام نمایشی الزامی است.
برای ثبت نام نمایشی به صفحه تنظیمات حساب کاربری مراجعه کنید.
  ";
            return  false;
        }



        $isBan = $this->getBanInformation();


        if (!$isBan) {
            return true;
        }

        if ($isBan->permanent) {
            $this->message = $userDisplayName . " برای شرکت در مسابقات این برگزارکننده به صورت دائم محروم شده است ";
            return  false;
        }


        if (!is_null($isBan->end_at)) {
            $deadLineTimeGregorian = verta($isBan->end_at)->format('j F Y');

            if (Carbon::now()->lte($isBan->end_at)) {
                $this->message = $userDisplayName . " تا تاریخ $deadLineTimeGregorian از شرکت در مسابقات این برگزارکننده محروم است  ";
                return  false;
            }
        }

        return true;
    }

    public function message()
    {
        return  empty($this->message) ? 'محدودیت‌های ورودی معتبر نمی‌باشند.' : $this->message;
    }

    private function getBanInformation()
    {
        $competitionOwner = $this->competition->user_id;
        return CompetitionBan::where([
                        "creator_id" => $competitionOwner,
                        "user_id"    => $this->current_user->id,
                    ])->first();
    }
}

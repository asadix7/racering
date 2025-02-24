<?php

// app/Rules/Restrictions.php

namespace App\Rules;

use App\Models\Meta;
use Illuminate\Contracts\Validation\Rule;
use Morilog\Jalali\Jalalian;

class Restrictions implements Rule
{
    protected $restrictions;
    protected $current_user;
    private $message;
    private $competition;

    protected $isValid = true;


    public function __construct($competition)
    {
        $this->restrictions = $competition->restrictions()->first();
        $this->competition  = $competition;
    }

    public function passes($attribute, $value)
    {
        $this->current_user = $value;

        if (!$this->current_user) {
            // اگر محدودیتی یافت نشد، می‌توانید آن را به عنوان معتبر در نظر بگیرید یا خطای مناسبی برگردانید.
            return false;
        }
        // اینجا شما باید محدودیت‌ها را بر اساس مدل Restriction چک کنید

        if (!$this->restrictions) {
            // اگر محدودیتی یافت نشد، می‌توانید آن را به عنوان معتبر در نظر بگیرید یا خطای مناسبی برگردانید.
            return true;
        }



        $this->checkProvince();
        $this->checkCity();
        $this->checkGender();
        $user_age = $this->FetchCurrentUserAge();
        $this->checkMinAge($user_age);
        $this->checkMaxAge($user_age);
        $Game_Rank = $this->FetchCurrentUserGameRank();

        $this->checkGameRank($Game_Rank);


        return $this->isValid;
    }

    public function message()
    {
        return  empty($this->message) ? 'محدودیت‌های ورودی معتبر نمی‌باشند.' : $this->message;
    }

    private function checkMinAge($user_age)
    {
        if ($this->restrictions->min_age > 0 && $user_age >= $this->restrictions->min_age) {
            $this->message = "محدودیت‌های ثبت نام برای سن  وجود دارد";
            $this->isValid = false;
        }
        return true;
    }

    private function checkMaxAge($user_age)
    {
        if ($this->restrictions->max_age > 0 && $user_age < $this->restrictions->max_age) {
            $this->message = "محدودیت‌های ثبت نام برای سن  وجود دارد";
            $this->isValid = false;
        }
    }

    private function FetchCurrentUserAge()
    {
        $user_age = 0;
        if (!is_null($this->current_user->birthday)) {
            $user_year  = explode("-", $this->current_user->birthday)[0] ?? 0;
            $jalaliDate = Jalalian::now();
            $jalaliYear = $jalaliDate->getYear();
            $user_age   = $jalaliYear - $user_year;
        }

        return $user_age;
    }

    private function checkProvince()
    {
        if ($this->restrictions->province > 0 && $this->current_user->province_id != $this->restrictions->province) {
            $this->message = "محدودیت‌های ثبت نام برای استان وجود دارد";
            $this->isValid = false;
        }
    }

    private function checkCity()
    {
        if ($this->restrictions->city > 0 && $this->current_user->city_id != $this->restrictions->city) {
            $this->message = "محدودیت‌های ثبت نام برای شهر وجود دارد";
            $this->isValid = false;
        }
    }

    private function checkGender()
    {
        if ($this->restrictions->gender > 0 && $this->current_user->gender != $this->restrictions->gender) {
            $this->message = "محدودیت‌های ثبت نام برای جنسیت  وجود دارد";
            $this->isValid = false;
        }
    }

    private function FetchCurrentUserGameRank()
    {
        $Game_Rank = Meta::where(['key' => 'Game_Rank_' . $this->competition->game_id,
            "metable_id"                => $this->current_user->id,
            "metable_type"              => "User"])->first();
        return $Game_Rank->value ?? 0;
    }

    private function checkGameRank(int $Game_Rank)
    {
        if ($this->restrictions->ranking_from > 0 && $this->restrictions->ranking_from <= $Game_Rank) {
            $this->message = "محدودیت‌های ثبت نام برای رنک بازی   وجود دارد";
            $this->isValid = false;
        }
        if ($this->restrictions->ranking_to > 0 && $Game_Rank <= $this->restrictions->ranking_to) {
            $this->message = "محدودیت‌های ثبت نام برای رنک بازی  وجود دارد";
            $this->isValid = false;
        }
    }
}

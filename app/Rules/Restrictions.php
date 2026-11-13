<?php

// app/Rules/Restrictions.php

namespace App\Rules;

use App\Models\Meta;
use App\Models\User;
use Illuminate\Contracts\Validation\Rule;
use Morilog\Jalali\Jalalian;

class Restrictions implements Rule
{
    protected $restrictions;
    protected User $current_user;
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



        // reset the state: the same rule instance may be evaluated more than once
        $this->isValid = true;
        $this->message = null;
        // اینجا شما باید محدودیت‌ها را بر اساس مدل Restriction چک کنید

        if (!$this->restrictions) {
            // اگر محدودیتی یافت نشد، می‌توانید آن را به عنوان معتبر در نظر بگیرید یا خطای مناسبی برگردانید.
            return true;
        }



        $this->checkProvince();
        $this->checkCity();
        $this->checkGender();

        $this->checkAge();
        $this->checkGameRank($this->FetchCurrentUserGameRank());


        return $this->isValid;
    }

    public function message()
    {
        return  empty($this->message) ? 'محدودیت‌های ورودی معتبر نمی‌باشند.' : $this->message;
    }

    // Allowed ages: min_age <= age <= max_age (both bounds inclusive, 0 / empty = no bound)
    private function checkAge()
    {
        $min = (int) $this->restrictions->min_age;
        $max = (int) $this->restrictions->max_age;

        if ($min <= 0 && $max <= 0) {
            return;
        }

        $age = $this->FetchCurrentUserAge();

        if (!$age) {
            $this->message = "برای شرکت در این مسابقه باید تاریخ تولد خود را در پروفایل ثبت کنید";
            $this->isValid = false;
            return;
        }

        if (($min > 0 && $age < $min) || ($max > 0 && $age > $max)) {
            $this->message = "سن شما در محدوده سنی مجاز این مسابقه (از {$min} تا {$max} سال) نیست";
            $this->isValid = false;
        }
    }

    private function FetchCurrentUserAge()
    {
       return $this->current_user->userAge();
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

    // Leaderboard position (1 = best) of the current user in this competition's game.
    // Mirrors RankingController: users (type <> 0) ordered by Game_Rank_{game} meta value DESC.
    // Returns 0 when the user is not on that leaderboard.
    private function FetchCurrentUserGameRank()
    {
        $key  = 'Game_Rank_' . $this->competition->game_id;
        $meta = Meta::where([
            'key'          => $key,
            'metable_id'   => $this->current_user->id,
            'metable_type' => 'User',
        ])->first();

        if (!$meta || $meta->value === null || $meta->value === '') {
            return 0;
        }

        $score = (int) $meta->value;

        $better = Meta::query()
            ->where('key', $key)
            ->where('metable_type', 'User')
            ->whereRaw('CAST(value AS SIGNED) > ?', [$score])
            ->whereIn('metable_id', User::where('type', '<>', '0')->select('id'))
            ->count();

        return $better + 1;
    }

    // Allowed ranks: ranking_from <= rank <= ranking_to (both bounds inclusive, 0 / empty = no bound)
    private function checkGameRank($Game_Rank)
    {
        $from = (int) $this->restrictions->ranking_from;
        $to   = (int) $this->restrictions->ranking_to;

        if ($from <= 0 && $to <= 0) {
            return;
        }

        $Game_Rank = (int) $Game_Rank;

        if ($Game_Rank <= 0 || ($from > 0 && $Game_Rank < $from) || ($to > 0 && $Game_Rank > $to)) {
            $this->message = "رتبه شما در بازی در محدوده رتبه مجاز این مسابقه نیست";
            $this->isValid = false;
        }
    }
}

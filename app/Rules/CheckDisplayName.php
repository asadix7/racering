<?php

// app/Rules/Restrictions.php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class CheckDisplayName implements Rule
{
    public function __construct()
    {
    }

    public function passes($attribute, $value)
    {
        $this->current_user = $value;

        if (!$this->current_user) {
            // اگر محدودیتی یافت نشد، می‌توانید آن را به عنوان معتبر در نظر بگیرید یا خطای مناسبی برگردانید.
            return false;
        }

        if (!$this->current_user) {
            return  $this->current_user->displayName != "کاربرمهمان";
            // اگر محدودیتی یافت نشد، می‌توانید آن را به عنوان معتبر در نظر بگیرید یا خطای مناسبی برگردانید.
        }

        return true;
    }

    public function message()
    {
        return  `برای شرکت در مسابقه تعیین نام نمایشی الزامی است.
برای ثبت نام نمایشی به صفحه تنظیمات حساب کاربری مراجعه کنید.
  `;
    }
}

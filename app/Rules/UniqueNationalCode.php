<?php

namespace App\Rules;

use App\Models\User;
use Illuminate\Contracts\Validation\Rule;

// A national code belongs to one account only, deleted accounts included.
class UniqueNationalCode implements Rule
{
    public function __construct(private int $userId)
    {
    }

    public function passes($attribute, $value)
    {
        $code = convert2english((string) $value);

        // older rows may have been saved with Persian or Arabic digits
        $latin    = range(0, 9);
        $variants = [
            $code,
            str_replace($latin, ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'], $code),
            str_replace($latin, ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'], $code),
        ];

        return !User::withTrashed()
            ->where('id', '!=', $this->userId)
            ->whereIn('code_melli', $variants)
            ->exists();
    }

    public function message()
    {
        return 'این کد ملی قبلا برای حساب دیگری ثبت شده است';
    }
}

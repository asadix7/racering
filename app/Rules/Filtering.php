<?php

namespace App\Rules;

use App\Models\BadWord;
use Illuminate\Contracts\Validation\Rule;

class Filtering implements Rule
{
    public function passes($attribute, $value)
    {
        $badWords = BadWord::all()->pluck('words')->toArray();

        foreach ($badWords as $word) {
            if ($this->containsBadWord($value, $word)) {
                return false;
            }
        }

        return true;
    }

    protected function containsBadWord(string $haystack, string $badWord): bool
    {
        // تبدیل کلمه به کاراکترهای یونیکد (برای فارسی ضروری است)
        $chars = preg_split('//u', $badWord, -1, PREG_SPLIT_NO_EMPTY);

        // هر حرف را escape می‌کنیم
        $escaped = array_map(fn($c) => preg_quote($c, '/'), $chars);

    // بین حروف اجازهٔ هر تعداد کاراکتر غیرحرف Unicode می‌دهیم (مثل فاصله، punctuation...)
    // \P{L} = هر چیزی که حرف نیست
    $pattern = implode('\P{L}*', $escaped);

    // با فلگ u برای یونیکد
    return (bool) preg_match("/$pattern/iu", $haystack);
}


    public function message()
    {
        return 'کلمات غیر مجاز';
    }
}

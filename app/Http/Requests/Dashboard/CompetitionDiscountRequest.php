<?php

namespace App\Http\Requests\Dashboard;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompetitionDiscountRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Persian / comma-formatted digits → plain digits ("۵۰,۰۰۰" → "50000").
     */
    protected function prepareForValidation()
    {
        $value = strtr((string) $this->input('offValue'), ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', ',' => '', '٬' => '', ' ' => '']);

        $this->merge(['offValue' => $value]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $user = $this->user();

        return [
            // only the user's own published competitions that are still open for sign-up
            'competition_id' => ['required', 'integer', Rule::in($user->getCompetitionAbletonHaveDiscount()->pluck('id')->all())],
            'offValue'       => [
                'required', 'integer', 'min:1000',
                function ($attribute, $value, $fail) use ($user) {
                    if ((int) $value > (int) $user->wallet) {
                        $fail('موجودی کیف پول شما (' . number_format((int) $user->wallet) . ' تومان) برای این مبلغ کافی نیست.');
                    }
                },
            ],
        ];
    }


    public function messages()
    {
        return [
            'competition_id.required' => 'لطفا یک مسابقه را انتخاب کنید.',
            'competition_id.integer'  => 'مسابقه انتخاب شده نامعتبر است.',
            'competition_id.in'       => 'برای این مسابقه نمی‌توان کد تخفیف ساخت. فقط مسابقات منتشر شده‌ای که هنوز شروع نشده‌اند مجاز هستند.',
            'offValue.required'       => 'مبلغ تخفیف را وارد کنید.',
            'offValue.integer'        => 'مبلغ تخفیف باید عدد باشد.',
            'offValue.min'            => 'مبلغ تخفیف نباید کمتر از ۱,۰۰۰ تومان باشد.',
        ];
    }
}

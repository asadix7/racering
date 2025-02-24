<?php

namespace App\Http\Requests\Dashboard;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class ComplaintListRequest extends FormRequest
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
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'page'   => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'integer'],
            's'      => ['nullable', 'string'],
        ];
    }

    public function messages()
    {
        return [
            'page.integer'   => 'صفحه باید یک عدد صحیح باشد.',
            'page.min'       => 'حداقل مقدار صفحه باید ۱ باشد.',
            'status.integer' => 'وضعیت باید یک عدد صحیح باشد.',
            'status.in'      => 'وضعیت انتخاب شده معتبر نیست.',
            's.string'       => 'مقدار جستجو باید یک رشته باشد.',
        ];
    }

    public function failedValidation(Validator $validator)
    {
        $response = [
            'ok'  => false,
            'msg' => $validator->messages()->first(),
        ];

        throw new HttpResponseException(response()->json($response, 422));
    }
}

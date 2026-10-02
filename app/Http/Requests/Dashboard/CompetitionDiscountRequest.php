<?php

namespace App\Http\Requests\Dashboard;

use Illuminate\Foundation\Http\FormRequest;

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
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {

        return [
            'competition_id' => ['required', 'integer', 'exists:competitions,id'],
            'offValue' => ['required', 'integer'],
        ];
    }


    public function messages()
    {
        return [
          //  'competition_id' => 'مقدار متن باید یک رشته مناسب باشد.',
        ];
    }
}

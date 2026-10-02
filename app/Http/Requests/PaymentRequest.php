<?php

namespace App\Http\Requests;

use App\Competition\CompetitionStrategyFactory;
use App\Http\Controllers\Dashboard\CompetitionController;
use App\Models\Competition\Competition;
use App\Rules\api\itsFirstOrder;
use App\Rules\HTMLContent;
use App\Rules\MaxTotalAwards;
use App\Rules\TimeStamps\AfterNow;
use App\Services\CompetitionService;
use Illuminate\Foundation\Http\FormRequest;

class PaymentRequest extends FormRequest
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
        $user      = auth()->user();


        return  [
            'amount'         => ['required', 'required_without:orderable_id', 'integer', 'min:0', 'max:50000000'],
            'orderable_type' => ['required_with:orderable_id', 'string', 'in:Competitions,User'],
            'orderable_id'   => ['required_with:orderable_type', 'integer', new itsFirstOrder($user->id, $this->get('orderable_type'))],
            'wallet'         => ['nullable', 'boolean'],
            'OffCoupon'         => ['nullable', 'string',
                'exists:competition_discount_codes,code,status,0'],
            'tariffId'       => ['nullable'],
            'data'           => ['nullable', 'array', 'max:20'],
            'data.*'         => ['nullable', 'string', 'max:255'],
            'redirect_route' => ['nullable'],
        ];
    }


    public function messages()
    {
        return [
            'OffCoupon'       => 'مقدار کدتخفیف.',
        ];
    }


}

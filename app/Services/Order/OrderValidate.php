<?php

namespace App\Services\Order;

use App\Models\User;
use App\Rules\api\itsFirstOrder;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class OrderValidate{

    public function validateRequest(Request $request, User $user)
    {
        $rules = [
            'amount' => ['required', 'integer', 'min:0', 'max:50000000'],
            'orderable_type' => ['required_with:orderable_id', 'string', 'in:Competitions,User'],
            'orderable_id' => ['required_with:orderable_type', 'integer', new itsFirstOrder($user->id, $request->get('orderable_type'))],
            'wallet' => ['nullable', 'boolean'],
            'coupon' => ['nullable', 'string'],
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            throw new Exception($validator->messages()->first());
        }
    }
}

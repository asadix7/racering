<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Rules\api\shebaValidation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BanksController extends Controller
{
    public function banks()
    {
        $banks   = config('banks');
        $results = [
            'ok'     => true,
            'result' => collect($banks)->map(function ($bank) {
                return ['name' => $bank['name']];
            }),
        ];
        return $results;
    }
    public function sheba(Request $request)
    {
        $validations = [
            'sheba' => ['required', 'string', new shebaValidation()],
        ];
        $validator = Validator::make($request->all(), $validations);
        $results   = [];
        if ($validator->fails()) {
            $error          = $validator->messages()->first();
            $results['ok']  = false;
            $results['msg'] = $error;
        } else {
            $sheba   = preg_replace('/\s+/', '', trim($request->sheba, 'IR-'));
            $shebaId = substr($sheba, 2, 3);

            $bank = collect(config('banks'))->first(function ($bank) use ($shebaId) {
                return $bank['shebaId'] === $shebaId;
            });
            if (is_null($bank)) {
                $results['ok']  = false;
                $results['msg'] = 'بانک مورد نظر یافت نشد';
            } else {
                $results['ok']   = true;
                $results['bank'] = $bank['name'];
            }
        }
        return $results;
    }
}

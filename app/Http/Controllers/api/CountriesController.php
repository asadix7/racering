<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Country;
use Illuminate\Http\Request;

class CountriesController extends Controller
{
    public function index(Request $request)
    {
        $results   = [];
        $countries = Country::query()->where('code', 'IR')->get();
        if (count($countries) !== 0) {
            $results['ok'] = true;
            foreach ($countries as $country) {
                $arr = [
                    'id'        => $country->id,
                    'name'      => $country->name,
                    'code'      => $country->code,
                    'phonecode' => $country->phonecode,
                ];
                $results['countries'][] = $arr;
            }
        } else {
            $results['ok']        = false;
            $results['err']       = "Nothing found";
            $results['countries'] = [];
        }
        return $results;
    }
}

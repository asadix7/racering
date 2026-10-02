<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CitiesController extends Controller
{
    public function index(Request $request)
    {
        $results = [];
        if ($request->has('province_id') && is_numeric($request['province_id'])) {
            $cities = DB::table('cities')->where('province_id', $request['province_id'])->get();
            if (count($cities) !== 0) {
                $results['ok'] = true;
                foreach ($cities as $city) {
                    $arr = [
                        'id'   => $city->id,
                        'name' => $city->name,
                    ];
                    $results['cities'][] = $arr;
                }
            } else {
                $results['ok']     = false;
                $results['err']    = "Nothing found";
                $results['cities'] = [];
            }
        } else {
            $results['ok']  = false;
            $results['err'] = "ابتدا استان را انتخاب کنید";
        }
        return $results;
    }
}

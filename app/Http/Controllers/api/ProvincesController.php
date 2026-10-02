<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProvincesController extends Controller
{
    public function index(Request $request)
    {
        $results = [];
        if ($request->has('country_id') && is_numeric($request['country_id'])) {
            $provinces = DB::table('provinces')->where('country_id', $request['country_id'])->get();
            if (count($provinces) !== 0) {
                $results['ok'] = true;
                foreach ($provinces as $province) {
                    $arr = [
                        'id'   => $province->id,
                        'name' => $province->name,
                    ];
                    $results['provinces'][] = $arr;
                }
            } else {
                $results['ok']        = false;
                $results['err']       = "Nothing found";
                $results['provinces'] = [];
            }
        } else {
            $results['ok']  = false;
            $results['err'] = "ابتدا کشور را انتخاب کنید";
        }
        return $results;
    }
}

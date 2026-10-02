<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Country;
use App\Models\Province;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class LocationController extends Controller
{
    public function index()
    {
        return view('admin.locations', ['ajaxUrl' => route('admin.locations.update')]);
    }
    public function manageLocations(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'on'     => 'required|string|in:countries,provinces,cities',
            'action' => 'required|string|in:create,update,remove',
        ]);
        $results = [];
        if ($validator->fails()) {
            $results['ok']  = false;
            $results['msg'] = $validator->messages()->first();
            return $results;
        }
        if ($request->action === "create" or $request->action === "update") {
            if ($request->on === "countries") {
                //Check Country Details
                $validations = [
                    'name'      => 'required|string',
                    'code'      => 'required|string',
                    'phonecode' => 'required|integer',
                ];
                if ($request->action === "update") {
                    $validations['id'] = 'required|integer|exists:countries,id';
                }
                $validator = Validator::make($request->all(), $validations);
                if ($validator->fails()) {
                    $results['ok']  = false;
                    $results['msg'] = $validator->messages()->first();
                    return $results;
                }
                //Create Or Update
                if ($request->action === "create") {
                    $country = new Country();
                } else {
                    $country = Country::find($request->id);
                }
                $country->name      = $request->name;
                $country->code      = Str::upper($request->code);
                $country->phonecode = $request->phonecode;
                $country->save();
                $results['id'] = $country->id;
            } elseif ($request->on === "provinces") {
                //Check Province Details
                $validations = [
                    'name'       => 'required|string',
                    'country_id' => 'required|integer|exists:countries,id',
                ];
                if ($request->action === "update") {
                    $validations['id'] = 'required|integer|exists:provinces,id';
                }
                $validator = Validator::make($request->all(), $validations);
                if ($validator->fails()) {
                    $results['ok']  = false;
                    $results['msg'] = $validator->messages()->first();
                    return $results;
                }
                //Create Or Update
                if ($request->action === "create") {
                    $province = new Province();
                } else {
                    $province = Province::find($request->id);
                }
                $province->name       = $request->name;
                $province->country_id = $request->country_id;
                $province->save();
                $results['id'] = $province->id;
            } elseif ($request->on === "cities") {
                //Check City Details
                $validations = [
                    'name'        => 'required|string',
                    'province_id' => 'required|integer|exists:provinces,id',
                ];
                if ($request->action === "update") {
                    $validations['id'] = 'required|integer|exists:cities,id';
                }
                $validator = Validator::make($request->all(), $validations);
                if ($validator->fails()) {
                    $results['ok']  = false;
                    $results['msg'] = $validator->messages()->first();
                    return $results;
                }
                //Create Or Update
                if ($request->action === "create") {
                    $city = new City();
                } else {
                    $city = City::find($request->id);
                }
                $city->name        = $request->name;
                $city->province_id = $request->province_id;
                $city->save();
                $results['id'] = $city->id;
            }
            $results['ok']  = true;
            $results['msg'] = "با موفقیت " . ($request->action === "create" ? "ایجاد" : "آپدیت") . " شد";
        } elseif ($request->action === 'remove') {
            $validations = [];
            if ($request->on === "countries") {
                $validations['id'] = "required|integer|exists:countries,id";
            } elseif ($request->on === "provinces") {
                $validations['id'] = "required|integer|exists:provinces,id";
            } else {
                $validations['id'] = "required|integer|exists:cities,id";
            }
            $validator = Validator::make($request->all(), $validations);
            if ($validator->fails()) {
                $errors = $validator->messages();
                return back()->withErrors(['error' => $validator->errors()->first()]);
            }
            if ($request->on === "countries") {
                Country::destroy($request->id);
            } elseif ($request->on === "provinces") {
                Province::destroy($request->id);
            } else {
                City::destroy($request->id);
            }
            $results['ok']  = true;
            $results['msg'] = "با موفقیت حذف شد";
        }
        return $results;
    }
}

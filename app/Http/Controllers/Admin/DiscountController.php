<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Competition\Competition;
use App\Models\Discount;
use App\Models\Province;
use App\Traits\DateConverter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Morilog\Jalali\Jalalian;

class DiscountController extends Controller
{
    use DateConverter;

    public function index()
    {
        $discounts = Discount::all();
        $cities = City::all();
        $provinces = Province::all();
        $competitions = Competition::all();
        return view('admin.discount.index',
            compact('competitions','discounts','cities','provinces'));
    }

    public function store(Request $request)
    {
        $data = $request->except(['competitions','cities','provinces']);
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'unique:discount'],
            'from'            => 'required',
            'to'              => 'required',
            'min_age'              => 'nullable',
            'max_age'              => 'nullable',
            'quantity'              => 'nullable|integer',
            'cities'              => 'nullable|array',
            'provinces'              => 'nullable|array',
            'competitions'              => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return back()->withErrors(['error' => $validator->errors()->first()]);
        }


        $data['start_at'] = $this->convertToGregorianDate($request->get('from'));
        $data['end_at']= $this->convertToGregorianDate($request->get('to'));

        $discount = Discount::create($data);
        $discount->cities()->attach($request->cities);
        $discount->provinces()->attach($request->provinces);
        $discount->competitions()->attach($request->competitions);

        return back()->with(['success' => 'کدتخفیف جدید با موفقیت ثبت شد']);
    }

    public function edit(Discount $plan)
    {
        $cities = City::all();
        $provinces = Province::all();
        $competitions = Competition::all();
        return view('admin.discount.edit', [
            'plan' => $plan,
            'cities' => $cities,
            'provinces' => $provinces,
            'competitions' => $competitions,
        ]);
    }

    public function update(Request $request, Discount $plan)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'unique:discount'],
            'from'            => 'required',
            'to'              => 'required',
            'min_age'              => 'nullable',
            'max_age'              => 'nullable',
            'quantity'              => 'nullable|integer',
            'cities'              => 'nullable|array',
            'provinces'              => 'nullable|array',
            'competitions'              => 'nullable|array',
        ]);
        if ($validator->fails()) {
            return back()->withErrors(['error' => $validator->errors()->first()]);
        }
        $from               = $this->convert($request->get('from'));
        [$year,$month,$day] = explode('-', $from);
        $fromDate           = (new Jalalian($year, $month, $day))->toCarbon();

        $to                 = $this->convert($request->get('to'));
        [$year,$month,$day] = explode('-', $to);
        $toDate             = (new Jalalian($year, $month, $day))->toCarbon();


        $plan->update([
            'start_at' => $fromDate,
            'end_at'   => $toDate,
            'name'     => $request->get('name'),
            'value'    => $request->get('value'),
        ]);


        return redirect()->route('admin.discount.all')->with(['success' => 'کدتخفیف با موفقیت ویرایش شد']);
    }
    public function destroy($id)
    {
        $plan = Discount::find($id);
        $plan->delete();
        return back()->with(['success' => 'کدتخفیف حذف شد']);
    }

    private function convert($string)
    {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];

        $num                  = range(0, 9);
        $convertedPersianNums = str_replace($persian, $num, $string);
        $englishNumbersOnly   = str_replace($arabic, $num, $convertedPersianNums);

        return $englishNumbersOnly;
    }
}

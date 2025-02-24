<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Discount;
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
        return view('admin.discount.index', [
            'discounts' => $discounts,
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'unique:discount'],
            'from' => ['required'],
            'to' => ['required'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors(['error' => $validator->errors()->first()]);
        }


        $fromDate = $this->convertToGregorianDate($request->get('from'));
        $toDate   = $this->convertToGregorianDate($request->get('to'));

        $Discount = Discount::create([
            'start_at' => $fromDate,
            'end_at'   => $toDate,
            'name'     => $request->get('name'),
            'value'    => $request->get('value'),
        ]);

        return back()->with(['success' => 'کدتخفیف جدید با موفقیت ثبت شد']);
    }

    public function edit(Discount $plan)
    {
        return view('admin.discount.edit', [
            'plan' => $plan,
        ]);
    }

    public function update(Request $request, Discount $plan)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', Rule::unique('discount')->ignore($plan->id)],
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

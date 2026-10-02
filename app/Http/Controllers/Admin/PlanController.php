<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PlanController extends Controller
{
    public function index()
    {
        $plans = Plan::all();
        return view('admin.plans.index', [
            'plans' => $plans,
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'   => ['required', 'unique:plans'],
            'days'   => ['required', 'integer', 'unique:plans'],
            'amount' => ['required', 'unique:plans'],
        ]);
        if ($validator->fails()) {
            return back()->withErrors(['error' => $validator->errors()->first()]);
        }
        Plan::create($request->all());
        return back()->with(['success' => 'تعرفه جدید با موفقیت ثبت شد']);
    }

    public function edit(Plan $plan)
    {
        return view('admin.plans.edit', [
            'plan' => $plan,
        ]);
    }

    public function update(Request $request, Plan $plan)
    {
        $validator = Validator::make($request->all(), [
            'name'   => ['required', Rule::unique('plans')->ignore($plan->id)],
            'days'   => ['required', 'integer', Rule::unique('plans')->ignore($plan->id)],
            'amount' => ['required', Rule::unique('plans')->ignore($plan->id)],
        ]);
        if ($validator->fails()) {
            return back()->withErrors(['error' => $validator->errors()->first()]);
        }
        $plan->update($request->all());
        return redirect()->route('admin.plans.all')->with(['success' => 'تعرفه با موفقیت ویرایش شد']);
    }
    public function destroy($id)
    {
        $plan = Plan::find($id);
        $plan->delete();
        return back()->with(['success' => 'تعرفه حذف شد']);
    }
}

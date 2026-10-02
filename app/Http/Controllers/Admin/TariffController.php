<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class TariffController extends Controller
{
    public function index()
    {
        $tariffs = Plan::all();
        return view('admin.tariffs.index', compact('tariffs'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'   => ['required', 'unique:tariffs'],
            'days'   => ['required', 'integer', 'unique:tariffs'],
            'amount' => ['required', 'unique:tariffs'],
        ]);
        if ($validator->fails()) {
            return back()->withErrors(['error' => $validator->errors()->first()]);
        }
        Plan::create($request->all());
        return back()->with(['success' => 'تعرفه جدید با موفقیت ثبت شد']);
    }

    public function edit(Plan $tariff)
    {
        return view('admin.tariffs.edit', compact('tariff'));
    }

    public function update(Request $request, Plan $tariff)
    {
        $validator = Validator::make($request->all(), [
            'name'   => ['required', Rule::unique('tariffs')->ignore($tariff->id)],
            'days'   => ['required', 'integer', Rule::unique('tariffs')->ignore($tariff->id)],
            'amount' => ['required', Rule::unique('tariffs')->ignore($tariff->id)],
        ]);
        if ($validator->fails()) {
            return back()->withErrors(['error' => $validator->errors()->first()]);
        }
        $tariff->update($request->all());
        return redirect()->route('admin.tariffs.all')->with(['success' => 'تعرفه با موفقیت ویرایش شد']);
    }
    public function destroy($id)
    {
        $tariff = Plan::find($id);
        $tariff->delete();
        return back()->with(['success' => 'تعرفه حذف شد']);
    }
}

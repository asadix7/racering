<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BadWord;
use Illuminate\Http\Request;

class BadWordsController extends Controller
{
    public function index()
    {
        $badwords = BadWord::latest()->paginate(20);
        return view('admin.badwords.index', compact('badwords'));
    }

    public function store(Request $request)
    {
        BadWord::create($request->all());
        return back()->with(['success' => 'عملیات با موفقیت انجام شد']);
    }

    public function destroy(BadWord $badWord)
    {
        $badWord->delete();
        return back()->with(['success' => 'عملیات با موفقیت انجام شد']);
    }
}

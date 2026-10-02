<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class suggestController extends Controller
{
    public function __invoke(Request $request)
    {
        $query = $request->input('query');
        $users = User::select('username', 'displayName')->where('username', 'like', "%{$query}%")->limit(10)->get();
        return response()->json($users);
    }
}

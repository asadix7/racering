<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;

class LogoutController extends Controller
{
    // Logout From my Account
    public function logout()
    {
        Auth::logout();
        return Redirect::route('home');
    }
}

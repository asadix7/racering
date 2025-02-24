<?php

namespace App\Http\Middleware;

use App\Enums\UserTypes;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $admin_groups = UserTypes::adminCases();

        if (strpos($request->route()->uri(), 'admin') !== false) {
            if (in_array(Auth::user()->type, $admin_groups)) { //if user type is Admin
                return $next($request);
            } else {
                return Redirect::route('home');
            }
        }
    }
}

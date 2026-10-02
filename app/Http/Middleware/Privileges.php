<?php

namespace App\Http\Middleware;

use App\Enums\UserTypes;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

class Privileges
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

        if (!auth()->check()) {
            return redirect()->route('login')->withErrors(['error' => 'ابتدا وارد حساب خود شوید.']);
        }

        if (! in_array(Auth::user()->type, UserTypes::adminCases())){
            return $next($request);
        }

        try {

            /** @var User $user */
            $user = auth()->user();

            if($user->type == UserTypes::GOD->value){
                return $next($request);
            }

            $currentRouteName = Route::currentRouteName();
            if($currentRouteName=='admin.home'){
                return $next($request);
            }


            if (!$user->hasPermissionTo($currentRouteName)) {
                return redirect()->route('admin.home')->withErrors(['error' => 'شما دسترسی لازم را ندارید.']);
            }



        } catch (PermissionDoesNotExist $e) {
            // ذخیره مسیر ناشناخته در لاگ اختصاصی
            Log::channel('missing_permissions')->info("Missing permission: {$currentRouteName}");

        }

        return $next($request);


    }

}

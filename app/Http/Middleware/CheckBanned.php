<?php

namespace App\Http\Middleware;

use App\Enums\UserRestrictionType;
use App\Models\User;
use App\Models\userRestriction;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckBanned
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
        if (auth()->check()) {
            /** @var User $currentUser */
            $currentUser = auth()->user();

            $hasFullBlockRestriction = $currentUser->userRestrictions()->where('restriction_type', UserRestrictionType::FULL_BLOCK->value)->exists();


            if( $hasFullBlockRestriction || ($currentUser->type == 0)){

                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login')->with('error', 'حساب شما مسدود شده است ، لطفا با پشتیبانی در تماس باشید .');
            }


        }
        return $next($request);
    }
}

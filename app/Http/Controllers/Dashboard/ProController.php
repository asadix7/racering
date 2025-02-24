<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Options;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ProController extends Controller
{
    //Get Authenticated User
    private User $user;
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $this->user = Auth::user();
            return $next($request);
        });
    }

    //Pro Plans
    public function proPlans()
    {
        $themeOptions = [];
        $isUserPro  = $this->user->isVip();
        $expired_at = null;
        if ($isUserPro) {

            if(isAdmin()){
                $expired_at = "ادمین ";
            }else{
                $value = $this->user->meta()->firstOrNew(['key' => 'isPro'])->value;
                $expired_at = json_decode($value)->expired_at;
                $v1         = verta(); // 1396-03-31 22:21:40
                $v2         = verta($expired_at);
                $expired_at = $v1->diffDays($v2);
            }

        }else{
            $themeOptions = json_decode(Options::firstWhere('key', 'themeOptions')->value, true);

        }

        return view('frontend.dashboard.pro', [
            'user'         => $this->user,
            'themeOptions' => $themeOptions,
            'expired_at'   => $expired_at,
            'isUserPro'    => !!$isUserPro,
        ]);
    }
}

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
        $isUserPro         = $this->user->isVip();
        $expired_at        = null;
        $subscription_date = null;
        if ($isUserPro) {

            if(isAdmin()){
                $expired_at        = "ادمین ";
                $subscription_date = '-';
            }else{
                $value             = $this->user->meta()->where('key', 'isPro')->latest('id')->first()?->value;
                $rawDate           = json_decode($value)->expired_at;
                $v1                = verta();
                $v2                = verta($rawDate);
                $expired_at        = $v1->diffDays($v2);
                $subscription_date = $v2->format('j F Y');
            }

        }else{
            $themeOptions = json_decode(Options::firstWhere('key', 'themeOptions')->value, true);

        }

        return view('frontend.dashboard.pro', [
            'user'              => $this->user,
            'themeOptions'      => $themeOptions,
            'expired_at'        => $expired_at,
            'isUserPro'         => !!$isUserPro,
            'subscription_date' => $subscription_date,
        ]);
    }
}

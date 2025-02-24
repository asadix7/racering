<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PasswordReset;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;

class ResetPasswordController extends Controller
{
    use ResetsPasswords;
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset requests
    | and uses a simple trait to include this behavior. You're free to
    | explore this trait and override any methods you wish to tweak.
    |
    */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    /**
     * Where to redirect users after resetting their password.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;
    public function showResetForm($token)
    {
        $data        = ['token' => $token, 'user_id' => request()->id];
        $reset_token = PasswordReset::where('user_id', $data['user_id'])
            ->whereBetween('created_at', [Carbon::now()->subHour(), Carbon::now()])
            ->firstWhere('token', $data['token']);
        if (is_null($reset_token)) {
            abort(403);
        }
        return view('auth.passwords.reset', $data);
    }
    public function reset(Request $request)
    {
        $request->validate([
            'user_id'  => ['required', 'integer', 'exists:users,id'],
            'token'    => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $token = PasswordReset::where('user_id', $request->user_id)
            ->whereBetween('created_at', [Carbon::now()->subHour(), Carbon::now()])
            ->firstWhere('token', $request->token);
        if (is_null($token)) {
            abort(403);
        } else {
            $user           = User::find($request->user_id);
            $user->password = Hash::make($request->password);
            $user->update();
            Auth::login($user);
            return Redirect::route('home');
        }
    }
}

<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\User;

class CheckoutController extends Controller
{
    public function checkoutRequest(User $user)
    {
        abort_unless((string) auth()->id() === (string) $user->id, 404);

        if ($user->wallet > 0 && !$user->hasUserActiveCheckout()) {
            $user->frozenAssets()->create([
                'amount' => $user->wallet,
                'status' => 1,
                'type'   => 'as_wallet',
            ]);
            return back()->with(['success' => 'درخواست تسویه حساب برای مدیر سایت ارسال شد']);
        }
        return back()->withErrors(['error' => 'شما قبلا یک درخواست تسویه حساب برای ادمین ارسال کرده اید']);
    }
}

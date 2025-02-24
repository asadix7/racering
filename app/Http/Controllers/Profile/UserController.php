<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    public function follow_User(Request $request) //Follow and Unfollow Users
    {
        $results       = [];
        $results['ok'] = false;
        if (isset($request->follow_user)) {
            if (!is_numeric($request->follow_user)) {
                $user_to = User::where('username', $request->follow_user)->first();
                if (isset($user_to->id)) {
                    $results['ok']  = true;
                    $results['err'] = 'تست';
                    //$user_id = Auth::user()->id;
                    $results['data'] = 'salam';
                } else {
                    $results['err'] = 'کاربر مورد نظر یافت نشد';
                }
            } else {
                $results['err'] = 'یوزرنیم وارد شده صحیح نمیباشد';
            }
        } else {
            $results['err'] = 'پارامتری به درستی ارسال نشده است';
        }
        return $results;
    }
}

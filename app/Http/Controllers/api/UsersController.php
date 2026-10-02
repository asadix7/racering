<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class UsersController extends Controller
{
    //Search For User Mentions
    public function search(Request $request)
    {
        $result    = [];
        $validator = Validator::make($request->all(), [
            'username' => ['required', 'string', 'min:1', 'max:255'],
        ]);
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
        } else {
            $result['ok'] = true;
            if ($request->has('username')) {
                $query           = $request->get('username');
                $result['users'] = User::where('type', '<>', '0')->where('username', 'LIKE', "%{$query}%")->take(10)->get()->map(function ($user) {
                    if ($user->type == 1) {
                        $type = 'مدیر';
                    } elseif ($user->type == 3) {
                        $type = 'پشتیبان';
                    } else {
                        $type = 'کاربر';
                    }
                    return [
                        'id'          => $user->id,
                        'username'    => $user->username,
                        'displayName' => $user->displayName(),
                        'avatar'      => $user->avatar(),
                        'url'         => $user->url(),
                        'type'        => $type,
                    ];
                });
            }
        }
        return $result;
    }
}

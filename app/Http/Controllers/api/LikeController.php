<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LikeController extends Controller
{
    public function save(Request $request)
    {
        if (!is_phone_active()) {
            $result['ok']  = false;
            $result['msg'] = 'کاربرانی که در سایت موبایلشان تایید نشده امکان فعالیت در این بخش را ندارند'; // نمایش اخرین خطا
            return $result;
        }

        $validator = Validator::make($request->all(), [
            'type' => ['required', 'string', 'in:BlogPost'],
            'id'   => ['required', 'integer'],
        ]);
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
            return $result;
        }
        $morphMap = Relation::getMorphedModel($request->type);
        $model    = new $morphMap();
        $likeable = $model->find($request->id);
        if (is_null($likeable)) {
            return [
                'ok'  => false,
                'msg' => 'آیدی مورد نظر وجود ندارد',
            ];
        }
        try {
            $result = auth()->user()->savePost($likeable);
        } catch (\Exception $e) {
            $result['ok']  = false;
            $result['msg'] = 'مشکلی پیش آمد';
        }
        return $result;
    }
    public function vote(Request $request)
    {
        if (!is_phone_active()) {
            $result['ok']  = false;
            $result['msg'] = 'کاربرانی که در سایت موبایلشان تایید نشده امکان فعالیت در این بخش را ندارند'; // نمایش اخرین خطا
            return $result;
        }

        $validator = Validator::make($request->all(), [
            'type'  => ['required', 'string', 'in:FAQ'],
            'id'    => ['required', 'integer'],
            'value' => ['required', 'string', 'in:1,-1'],
        ]);
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
            return $result;
        }
        $morphMap = Relation::getMorphedModel($request->type);
        $model    = new $morphMap();
        $likeable = $model->find($request->id);
        if (is_null($likeable)) {
            return [
                'ok'  => false,
                'msg' => 'آیدی مورد نظر وجود ندارد',
            ];
        }
        try {
            $result = auth()->user()->votePost($likeable, $request->value);
        } catch (\Exception $e) {
            $result['ok']  = false;
            $result['msg'] = 'مشکلی پیش آمد';
        }
        return $result;
    }
    public function rate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type'  => ['required', 'string', 'in:BlogPost'],
            'id'    => ['required', 'integer'],
            'value' => ['required', 'string', 'min:1', 'max:5'],
        ]);
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
            return $result;
        }
        $morphMap = Relation::getMorphedModel($request->type);
        $model    = new $morphMap();
        $likeable = $model->find($request->id);
        if (is_null($likeable)) {
            return [
                'ok'  => false,
                'msg' => 'آیدی مورد نظر وجود ندارد',
            ];
        }
        try {
            $result = auth()->user()->ratePost($likeable, $request->value);
        } catch (\Exception $e) {
            $result['ok']  = false;
            $result['msg'] = 'مشکلی پیش آمد';
        }
        return $result;
    }
    public function toggleLike(Request $request)
    {
        if (!is_phone_active()) {
            $result['ok']  = false;
            $result['msg'] = 'کاربرانی که در سایت موبایلشان تایید نشده امکان فعالیت در این بخش را ندارند'; // نمایش اخرین خطا
            return $result;
        }

        $validator = Validator::make($request->all(), [
            'type' => ['required', 'string', 'in:Comment,Tweet'],
            'id'   => ['required', 'integer'],
        ]);
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
            return $result;
        }
        $morphMap = Relation::getMorphedModel($request->type);
        $model    = new $morphMap();
        $likeable = $model->find($request->id);
        if (is_null($likeable)) {
            return [
                'ok'  => false,
                'msg' => 'آیدی مورد نظر وجود ندارد',
            ];
        }
        try {
            $result = auth()->user()->toggleLikePost($likeable);
        } catch (\Exception $e) {
            $result['ok']  = false;
            $result['msg'] = 'مشکلی پیش آمد';
        }
        return $result;
    }
    public function toggleDislike(Request $request)
    {
        if (!is_phone_active()) {
            $result['ok']  = false;
            $result['msg'] = 'کاربرانی که در سایت موبایلشان تایید نشده امکان فعالیت در این بخش را ندارند'; // نمایش اخرین خطا
            return $result;
        }

        $validator = Validator::make($request->all(), [
            'type' => ['required', 'string', 'in:Comment,Tweet'],
            'id'   => ['required', 'integer'],
        ]);
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
            return $result;
        }
        $morphMap = Relation::getMorphedModel($request->type);
        $model    = new $morphMap();
        $likeable = $model->find($request->id);
        if (is_null($likeable)) {
            return [
                'ok'  => false,
                'msg' => 'آیدی مورد نظر وجود ندارد',
            ];
        }
        try {
            $result = auth()->user()->toggleDislikePost($likeable);
        } catch (\Exception $e) {
            $result['ok']  = false;
            $result['msg'] = 'مشکلی پیش آمد';
        }
        return $result;
    }
    public function toggleFollow(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => ['required', 'string', 'in:User,Competitions'],
            'id'   => ['required', 'integer'],
        ]);
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
            return $result;
        }
        if ($request->type == "User" && $request->id == auth()->user()->id) {
            $result['ok']  = false;
            $result['msg'] = "خودتان را نمیتوانید فالو کنید"; // نمایش اخرین خطا
            return $result;
        }

        $morphMap = Relation::getMorphedModel($request->type);
        $model    = new $morphMap();
        $likeable = $model->find($request->id);
        if (is_null($likeable)) {
            return [
                'ok'  => false,
                'msg' => 'آیدی مورد نظر وجود ندارد',
            ];
        }
        try {
            $result = auth()->user()->toggleFollow($likeable);
        } catch (\Exception $e) {
            $result['ok']  = false;
            $result['msg'] = 'مشکلی پیش آمد';
        }
        return $result;
    }
    public function unfollow(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => ['required', 'string', 'in:User,Competitions,BlogPost'],
            'id'   => ['nullable', 'integer'],
        ]);
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
            return $result;
        }
        if (is_null($request->id)) {
            try {
                $result = auth()->user()->unfollowAll($request->type);
            } catch (\Exception $e) {
                $result['ok']  = false;
                $result['msg'] = 'مشکلی پیش آمد';
            }
        } else {
            $morphMap = Relation::getMorphedModel($request->type);
            $model    = new $morphMap();
            $likeable = $model->find($request->id);
            if (is_null($likeable)) {
                return [
                    'ok'  => false,
                    'msg' => 'آیدی مورد نظر وجود ندارد',
                ];
            }
            try {
                $result = auth()->user()->unfollow($likeable);
            } catch (\Exception $e) {
                $result['ok']  = false;
                $result['msg'] = 'مشکلی پیش آمد';
            }
        }
        return $result;
    }
}

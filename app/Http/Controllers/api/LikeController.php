<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Services\AntiSpamService;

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
            'type' => ['required', 'string', 'in:BlogPost,Tweet'],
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
        if ($request->has('desired_user_follow')) {
            abort_unless($request->isMethod('POST'), 405);
            $data = $request->validate([
                'type' => ['required', 'in:User'],
                'id' => ['required', 'integer', 'min:1'],
                'desired_user_follow' => ['required', 'boolean'],
            ]);
            $actor = $request->user();
            abort_unless($actor instanceof \App\Models\User, 401);

            // Keep the shared quota. Explicit-state retries need no toggle duplicate fingerprint.
            $spam = app(AntiSpamService::class)->check('follows', $request);
            if (!$spam['ok']) return $spam;

            return app(\App\Services\UserFollowIntent::class)->set(
                $actor, (int) $data['id'], (bool) $data['desired_user_follow']
            );
        }

        $validator = Validator::make($request->all(), [
            'type' => ['required', 'string', 'in:User,Competitions'],
            'id'   => ['required', 'integer'],
        ]);
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
            return $result;
        }
        $spam = app(AntiSpamService::class)->check('follows', $request, $request->type . '|' . $request->id . '|toggle');
        if (!$spam['ok']) return $spam;
        if ($request->type == "User") {
            if ($request->id == auth()->user()->id) {
                $result['ok']  = false;
                $result['msg'] = "خودتان را نمیتوانید فالو کنید"; // نمایش اخرین خطا
                return $result;
            }
            if (auth()->user()->isOnYourBlockList($request->id)) {
                $result['ok']  = false;
                $result['msg'] = "این کاربر در لیست مسدود شده‌های شما قرار دارد";
                return $result;
            }
            if (auth()->user()->iAmInHisBlockList($request->id)) {
                $result['ok']  = false;
                $result['msg'] = "امکان دنبال کردن این کاربر وجود ندارد";
                return $result;
            }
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
        $spam = app(AntiSpamService::class)->check('follows', $request, $request->type . '|' . $request->id . '|unfollow');
        if (!$spam['ok']) return $spam;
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

    public function repost(Request $request)
    {
        if (!auth()->check()) {
            return ['ok' => false, 'msg' => 'برای بازنشر باید وارد حساب کاربری شوید'];
        }
        if (!is_phone_active()) {
            return ['ok' => false, 'msg' => 'کاربرانی که در سایت موبایلشان تایید نشده امکان فعالیت در این بخش را ندارند'];
        }

        $validator = Validator::make($request->all(), [
            'id'   => ['required', 'integer', 'exists:tweets,id'],
            'text' => ['nullable', 'string', 'max:1000'],
        ]);
        if ($validator->fails()) {
            return ['ok' => false, 'msg' => $validator->errors()->first()];
        }

        $original = \App\Models\Tweet::find($request->id);
        if (!$original || $original->publish != 1) {
            return ['ok' => false, 'msg' => 'پست مورد نظر یافت نشد'];
        }
        if (
            $original->from_id != auth()->id()
            && (auth()->user()->isOnYourBlockList($original->from_id) || auth()->user()->iAmInHisBlockList($original->from_id))
        ) {
            return ['ok' => false, 'msg' => 'پست مورد نظر یافت نشد'];
        }

        // Prevent reposting one's own post (optional — remove if desired)
        // Check if user already reposted this post
        $already = \App\Models\Tweet::where('from_id', auth()->id())
            ->where('repost_id', $original->id)
            ->where('type', 'repost')
            ->exists();
        if ($already) {
            return ['ok' => false, 'msg' => 'شما قبلاً این پست را بازنشر داده‌اید'];
        }

        $userId = auth()->id();
        $tweet  = \App\Models\Tweet::create([
            'from_id'   => $userId,
            'to_id'     => $userId,
            'type'      => 'repost',
            'title'     => $original->title,
            'content'   => ['text' => $request->text ?? ''],
            'publish'   => 1,
            'repost_id' => $original->id,
        ]);

        $count = \App\Models\Tweet::where('repost_id', $original->id)->where('type', 'repost')->count();

        return ['ok' => true, 'msg' => 'بازنشر با موفقیت انجام شد', 'count' => $count];
    }
}

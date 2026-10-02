<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\ReportComment;
use App\Models\User;
use App\Traits\DateConverter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Morilog\Jalali\Jalalian;
use App\Events\UserTaged;

class CommentController extends Controller
{
    use DateConverter;

    public function index(Request $request)
    {
        $sname        = $request->sname   ?? 0;
        $phone        = $request->phone   ?? 0;
        $id        = $request->id   ?? 0;

        $type = (int) $request->type ?? -1; // مقدار user_id مورد نظر
        $key  = $request->key       ?? 0;
        $user_id  = $request->user_id       ?? 0;

        $from = $request->from ?? 0; // مقدار user_id مورد نظر
        $to   = $request->to   ?? 0; // مقد
        $fromDate = $toDate = '';


        $comments = Comment::with(['commentable',"user"])->orderByRaw('publish = 0, created_at DESC')

            ->when($from && $to, function ($query) use ($from,$to) {
                $fromDate = $this->convertToGregorianDate($from);
                $toDate   = $this->convertToGregorianDate($to);
                return $query->whereBetween('created_at', [$fromDate, $toDate]);
            });


        $comments->where(function ($query) use ($type, $key,$user_id) {

            if ($type >= 0) {
                $query->where('publish', '=', $type);
            }

            if ($user_id > 0) {
                $query->where('user_id', $user_id);
            }

            $query->where(function ($query) use ($key) {
                if (!empty($key)) {
                    $query->orWhere('content', 'LIKE', "%{$key}%");
                    $query->orWhere('title', 'LIKE', "%{$key}%");
                }
            });


        });

        $comments->whereHas("user",function ($query) use ($phone, $sname) {

            if (!empty($phone)) {
                $phone = convert2english($phone);
                $query->where('users.phone', 'LIKE', "%{$phone}%");
            }

            if (!empty($sname)) {
                $query->where('displayName', 'LIKE', "%{$sname}%")
                    ->orWhere('username', 'LIKE', "%{$sname}%")
                     ->orWhere('lname', 'LIKE', "%{$sname}%")
                     ->orWhere('fname', 'LIKE', "%{$sname}%");

            }
        });


        $comments->where(function ($query) use ($id) {
            if ($id > 0) {
                $query->where('id', $id);
            }
        });

        $comments->where(function ($query) use ($type) {
            if ($type >= 0) {
                $query->where('publish', '=', $type);
            }
        });


        $commentsRows = $comments->paginate(config('app.admin.pagination_limit'))
            ->withQueryString();


        $uniqueUserNames = Comment::select('user_id')
            ->groupBy('user_id')
            ->pluck('user_id')
            ->map(function ($userId) {
                $userData = User::query()->find($userId);
                $username = empty($userData) ? "" : $userData->username;
                return['id' => $userId, "name" => $username];
            });
        return view('admin.comments', ['comments' => $commentsRows,
            'uniqueUserNames'                     => $uniqueUserNames,
        ]);
    }
    public function action(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'comment_id' => ['required', 'string', 'exists:comments,id'],
            'status'     => ['required', 'integer', 'in:-1,0,1'],
        ]);
        $results = [];
        if ($validator->fails()) {
            $results['ok']  = false;
            $results['msg'] = $validator->errors()->first();
        } else {
            $status        = (int)$request->get('status');
            $comment       = Comment::firstWhere(['id' => $request->get('comment_id')]);
            $results['ok'] = true;
            if ($status == -1) {
                $comment->delete();
                $results['msg'] = 'با موفقیت حذف شد';
            } else {
                $comment->publish = $status;
                $comment->save();

                if ($status == 1) {
                    event(new UserTaged($comment));
                }

                $results['msg'] = 'وضعیت با موفقیت تغییر کرد';
            }
        }
        return $results;
    }


    public function reports(Request $request)
    {
        $type = (int)$request->type ?? -1; // مقدار user_id مورد نظر
        $key  = $request->key       ?? 0;

        $from = $request->from ?? 0; // مقدار user_id مورد نظر
        $to   = $request->to   ?? 0; // مقد

        $reports = ReportComment::with(['reportable', 'user'])->orderBy('created_at', 'ASC');
        $rows = $reports->paginate(config('app.admin.pagination_limit'))->withQueryString();



        return view('admin.commentsReports', ['reports' =>$rows ,
        ]);
    }
}

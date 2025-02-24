<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotifications;
use App\Models\User;
use App\Notifications\NewAnnouncement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class NotificationController extends Controller
{
    private $types;
    public function __construct()
    {
        $this->types = collect(config('app.admin.notifications'));
    }

    public function index(Request $request)
    {
        $presentable = $this->getNotifications();


        //read or unread filter
        if ($request->filled('is_read')) {
            $isRead = (bool)$request->get('is_read');

            if ($isRead) {
                $presentable->whereNotNull('read_at');
            } else {
                $presentable->whereNull('read_at');
            }
        }
        else {
            $presentable->orderByRaw('ISNULL(read_at),created_at DESC');
        }

        if ($request->filled('type') && $request->get('type') !== 'all') {
            $presentable->where(['type' => @$this->types->get($request->get('type'))['class']]);
        }
        else {
            $presentable->whereIn('type', $this->types->pluck('class'));
        }
        if ($request->get('is_read') == 2) {
            $notifications = AdminNotifications::paginate(config('app.admin.pagination_limit'))  ->withQueryString() ;
        } else {

            $notifications = $presentable->paginate(config('app.admin.pagination_limit')) ->withQueryString();
        }


        return view("admin.notifications", [
            'notifications' => $notifications,
            'types'         => $this->types,
            'is_read'       => $request->get('is_read'),
        ]);
    }

    public function create(Request $request)
    {
        return view("admin.add_notif", []);
    }

    public function sendAnnouncement(Request $request)
    {
        $title = $request->input('title');
        $body  = $request->input('content');

        $AdminNotifications        = new AdminNotifications();
        $AdminNotifications->title = $title;
        $AdminNotifications->text  = $body;
        $AdminNotifications->save();


        $users = User::all();

        foreach ($users as $user) {
            $user->notify(new NewAnnouncement($title, $body));
        }

        return redirect()->back()->with('success', 'اعلان با موفقیت ارسال شد.');
    }


    public function readAll()
    {
        $this->getNotifications()->whereNull('read_at')->update(['read_at' => Carbon::now()]);
        return redirect()->route('admin.notifications.all');
    }

    public function read(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => ['required', 'string', 'exists:notifications,id'],
        ]);
        $results = [];
        if ($validator->fails()) {
            $results['ok']  = false;
            $results['msg'] = $validator->errors()->first();
        } else {
            $this->getNotifications()->whereNull('read_at')->where(['id' => $request->get('id')])->update(['read_at' => Carbon::now()]);
            $results['ok'] = true;
        }
        return $results;
    }

    public function getNotifications()
    {
        return auth()->user()->notifications();
    }
}

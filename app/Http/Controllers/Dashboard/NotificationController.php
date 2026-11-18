<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\CompetitionAdmin;
use App\Notifications\competition\CompetitionAdminInvitedNotification;
use App\Notifications\competition\CompetitionAdminRespondedNotification;
use App\Http\Controllers\Controller;
use App\Models\Competition\Competition;
use App\Models\Invite;
use App\Notifications\InvitedNotifications;
use App\Notifications\User\FollowNotifications;
use App\Notifications\User\FollowRequestNotification;
use App\Models\Like;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class NotificationController extends Controller
{
    public const PER_PAGE = 15;

    //Get Authenticated User
    private $user;
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $this->user = Auth::user();
            return $next($request);
        });
    }

    // Just Show a View
    public function myNotifications()
    {

        return view('frontend.dashboard.notifications', [
            'user' => $this->user,
            'notificationsTypes' => array_keys(config('app.dashboard.notificationName')),
        ]);
    }
    public function ajaxNotifications(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page'   => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'integer', 'in:0,1,2'], //its a Filter => 0 is Unread,1 is Read,2 is All
            's'      => ['nullable', 'string'],
            'notificationType'      => ['nullable', 'integer'],
        ]);
        $result = [];
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // Show First Error
        } else {
            $result['currentPage'] = $page = $request->has('page') ? (int)$request->get('page') : 1;
            $result['perPage']     = self::PER_PAGE;
            $skip                  = ($page * self::PER_PAGE) - self::PER_PAGE;
            $status                = $request->has('status') ? (int)$request->get('status') : 2;



            $notifications = $this->user->morphMany(DatabaseNotification::class, 'notifiable')
                ->orderByRaw('created_at DESC') //Must Sort Notification's Unread First
                ->whereIn('type', config('app.dashboard.notificationTypes'));


            $notificationType = $request->get('notificationType',-1);


            //Search
            if ($request->has('s')) {
                $search = $request->get('s');
                $notifications->where(function ($query) use ($search) {
                    $query->where('type', 'LIKE', "%$search%")
                        ->orWhere("data->title","LIKE","%$search%")
                        ->orWhere('data->text', 'LIKE', "%$search%")
                        ->orWhere('data->type', 'LIKE', "%$search%");
                });
            }
            if ($notificationType>= 0) {
                $allNotificationCats= array_keys(config('app.dashboard.notificationName'));

                $getTypesOfCat = $allNotificationCats[$notificationType];
                $getTypesName = config('app.dashboard.notificationName')[$getTypesOfCat];

                $notifications->where(function ($query) use ($getTypesName) {
                    $query->whereIn('type',$getTypesName);
                });
            }

            //Status ID
            if ($status == 0) {
                // Notifications unread
                $notifications->whereNull('read_at');
            } elseif ($status == 1) {
                // Notifications read
                $notifications->whereNotNull('read_at');
            }




            $result['countAll']      = $notifications->count();
            $result['notifications'] = $notifications->skip($skip)
                ->take(self::PER_PAGE)->get()->map(function ($notification) {
                $v    = verta($notification->created_at);
                $data = [
                    'id'           => $notification->id,
                    'data'         => @$notification->data,
                    'type'         => $notification->type,
                    'markedAsRead' => !is_null($notification->read_at),
                    'createdAt'    => [
                        'date' => $v->format('Y.n.j'),
                        'time' => $v->format('H:i'),
                    ],
                ];

                //Append Status For Invite Requests
                if ($notification->type == InvitedNotifications::class) {
                    $invite = Invite::find(@$notification->data['invite_id']);
                    if (!is_null($invite)) {
                        $data['avatars'] = $this->avatarsOf([$invite->user_id]);
                        $data['status'] = [
                            'code' => $invite->status,
                            'text' => $invite->status(),
                        ];
                    }
                }

                // Status of a competition admin invite
                if ($notification->type == CompetitionAdminInvitedNotification::class) {
                    $admin = CompetitionAdmin::find(@$notification->data['admin_invite_id']);
                    if (!is_null($admin)) {
                        $data['avatars'] = $this->avatarsOf([$admin->inviter_id]);
                        $data['status']  = [
                            'code' => $admin->status,
                            'text' => $admin->statusText(),
                        ];
                    }
                }

                // Follower avatar(s); `follower_ids` allows grouped follow notifications
                if ($notification->type == FollowNotifications::class) {
                    $data['avatars'] = $this->avatarsOf(@$notification->data['follower_ids'] ?: [@$notification->data['follower_id']]);
                }

                // Accept / reject for an opponent's proposed time or submitted result
                if ($action = $this->matchAction($notification)) {
                    $data['matchAction'] = $action;
                }

                // Pending state for private-profile follow requests
                if ($notification->type == FollowRequestNotification::class) {
                    $requesterId = @$notification->data['requester_id'];
                    $data['requesterId'] = $requesterId;
                    $data['avatars']     = $this->avatarsOf([$requesterId]);
                    $data['pending']     = $requesterId && $this->user->hasPendingFollowRequestFrom((int) $requesterId);
                }
                return $data;
            });
        }
        return $result;
    }
    // kind / match ids plus whether the user still has to answer; null for other notification types
    private function matchAction($notification): ?array
    {
        $kinds = [
            \App\Notifications\SetMatchStartTimeByCompetitor::class => 'time',
            \App\Notifications\Match\MatchResultProposed::class     => 'result',
        ];
        $kind = $kinds[$notification->type] ?? null;
        if (!$kind || empty($notification->data['match_id'])) {
            return null;
        }

        $service = app(\App\Services\Match\MatchResponseService::class);
        $match   = $service->findMatch((int) $notification->data['match_type'], $notification->data['match_id']);
        $pending = $kind === 'time' ? $service->timeOffer($this->user, $match) : $service->resultOffer($this->user, $match);

        return [
            'kind'    => $kind,
            'matchId' => (string) $notification->data['match_id'],
            'type'    => (int) $notification->data['match_type'],
            'pending' => (bool) $pending,
        ];
    }

    private function avatarsOf(array $userIds): array
    {
        return User::whereIn('id', array_filter($userIds))->get()
            ->map(fn ($user) => $user->avatar())
            ->values()
            ->all();
    }

    public function markAsRead(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => ['required', 'string'],
        ]);
        $result = [];
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // Show First Error
        } else {
            $notification = $this->user->notifications()->firstWhere(['id' => $request->get('id')]);
            if (is_null($notification)) {
                $result['ok']  = false;
                $result['msg'] = 'اعلان مورد نظر یافت نشد';
            } else {
                $notification->markAsRead();
                $result['ok'] = true;
            }
        }
        return $result;
    }

    // Accept Or Deny Invite Request
    public function inviteResponse(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'      => ['required', 'string'],
            'confirm' => ['required', 'boolean'],
        ]);
        $result = [];
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // Show First Error
        } else {
            $invite = $this->user->invites()->find($request->get('id'));
            if (is_null($invite)) {
                $result['ok']  = false;
                $result['msg'] = 'دعوتنامه ای یافت نشد';
            } else {
                if ($invite->status === 1) {
                    if ((bool) $request->get('confirm')) {
                        /** @var Competition $competition */
                        $competition = $invite->competition()->first();
                        if (!is_null($competition)) {
                            $competition->participateAction($this->user);
                            $invite->status = 3;
                            $invite->save();
                            $result['ok']     = true;
                            $result['msg']    = 'دعوتنامه تایید شد';
                            $result['status'] = $invite->status();
                        } else {
                            $result['ok']  = false;
                            $result['msg'] = 'مسابقه ای یافت نشد';
                        }
                    } else {
                        $invite->status = 2;
                        $invite->save();
                        $result['ok']     = true;
                        $result['msg']    = 'دعوتنامه رد شد';
                        $result['status'] = $invite->status();
                    }
                } else {
                    $result['ok']  = false;
                    $result['msg'] = 'دعوتنامه منقضی شده است';
                }
            }
        }
        return $result;
    }

    // Accept Or Deny a competition admin invite
    public function adminInviteResponse(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'      => ['required', 'integer'],
            'confirm' => ['required', 'boolean'],
        ]);
        if ($validator->fails()) {
            return ['ok' => false, 'msg' => $validator->messages()->first()];
        }

        /** @var CompetitionAdmin|null $admin */
        $admin = CompetitionAdmin::query()
            ->where('user_id', $this->user->id)
            ->find((int) $request->get('id'));
        if (is_null($admin)) {
            return ['ok' => false, 'msg' => 'دعوتنامه ای یافت نشد'];
        }
        if (!$admin->isPending()) {
            return ['ok' => false, 'msg' => 'دعوتنامه منقضی شده است', 'status' => $admin->statusText()];
        }

        $competition = $admin->competition;
        if (is_null($competition)) {
            $admin->update(['status' => CompetitionAdmin::STATUS_CANCELED]);
            return ['ok' => false, 'msg' => 'مسابقه یافت نشد و دعوتنامه منقضی شده است', 'status' => $admin->statusText()];
        }

        $confirm = (bool) $request->get('confirm');
        $admin->update(['status' => $confirm ? CompetitionAdmin::STATUS_ACCEPTED : CompetitionAdmin::STATUS_REJECTED]);
        ($admin->inviter ?? $competition->user)?->notify(new CompetitionAdminRespondedNotification($admin));

        return [
            'ok'      => true,
            'msg'     => $confirm ? 'شما ادمین مسابقه شدید' : 'دعوتنامه رد شد',
            'status'  => $admin->statusText(),
            'editUrl' => $confirm ? route('dashboard.competitions.edit', $competition->id) : null,
        ];
    }

    // Accept or deny a follow request on a private profile
    public function followRequestResponse(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'      => ['required', 'integer'],
            'confirm' => ['required', 'boolean'],
        ]);
        if ($validator->fails()) {
            return ['ok' => false, 'msg' => $validator->messages()->first()];
        }
        $pending = $this->user->likes()
            ->where('action', Like::FOLLOW_REQUEST)
            ->where('user_id', $request->get('id'))
            ->first();
        if (is_null($pending)) {
            return ['ok' => false, 'msg' => 'درخواستی یافت نشد'];
        }
        if ((bool) $request->get('confirm')) {
            $pending->delete();
            $this->user->likes()->create(['action' => Like::FOLLOW, 'user_id' => (int) $request->get('id')]);
            return ['ok' => true, 'msg' => 'درخواست دنبال کردن تایید شد', 'status' => 'تایید شد'];
        }
        $pending->delete();
        return ['ok' => true, 'msg' => 'درخواست دنبال کردن رد شد', 'status' => 'رد شد'];
    }

    // Mark all notifications as read
    public function readAll(Request $request)
    {
        $this->user->unreadNotifications->markAsRead();
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => true]);
        }
        return redirect()->route('dashboard.notifications');
    }

    // Get notifications structured for header dropdown/drawer menu
    public function menuNotifications(Request $request)
    {
        $allNotifications = $this->user->morphMany(DatabaseNotification::class, 'notifiable')
            ->orderBy('created_at', 'DESC')
            ->whereIn('type', config('app.dashboard.notificationTypes', []))
            ->take(30)
            ->get();

        $announcementTypes = [
            \App\Notifications\NewAnnouncement::class,
            \App\Notifications\CompetitionAnnouncements::class,
        ];

        $formatItem = function ($notification) {
            $v = verta($notification->created_at);

            if ($v->isToday()) {
                $timeFormatted = 'امروز';
            } elseif ($v->isYesterday()) {
                $timeFormatted = 'دیروز';
            } else {
                $timeFormatted = $v->format('j F، H:i');
            }

            $title = @$notification->data['title'] ?? @$notification->data['type'] ?? 'اعلان جدید';
            $text  = @$notification->data['text'] ?? @$notification->data['message'] ?? '';
            $url   = @$notification->data['url'] ?? @$notification->data['link'] ?? null;

            $item = [
                'id'           => $notification->id,
                'title'        => $title,
                'text'         => $text,
                'url'          => $url,
                'type'         => $notification->type,
                'markedAsRead' => !is_null($notification->read_at),
                'createdAt'    => [
                    'date'     => $v->format('Y/m/d'),
                    'time'     => $v->format('H:i'),
                    'friendly' => $timeFormatted,
                ],
            ];

            if ($notification->type == CompetitionAdminInvitedNotification::class) {
                $admin = CompetitionAdmin::with(['inviter', 'competition'])->find(@$notification->data['admin_invite_id']);
                if ($admin && $admin->competition) {
                    $inviter     = $admin->inviter ?? $admin->competition->user;
                    $competition = $admin->competition;
                    $game        = $competition->game();
                    $thumbnail   = $game ? getImage($game->gamePictures, 0, 'sm-thumb') : null;
                    if (empty($thumbnail)) {
                        $thumbnail = $competition->thumbnail();
                    }
                    $item['invite'] = [
                        'id'               => 'admin-' . $admin->id, // player invites use uuids; keep the two apart in the menu
                        'kind'             => 'admin',
                        'status'           => $admin->status,
                        'statusText'       => $admin->statusText(),
                        'isPending'        => $admin->isPending(),
                        'permissions'      => $admin->permissionLabels(),
                        'inviterName'      => $inviter ? (string) $inviter->displayName() : '',
                        'inviterAvatar'    => $inviter ? $inviter->avatar() : null,
                        'inviterUrl'       => $inviter ? $inviter->url() : null,
                        'competitionTitle' => $competition->title,
                        'competitionUrl'   => $competition->url(),
                        'gameName'         => $game ? $game->name() : '',
                        'thumbnail'        => $thumbnail ? (string) $thumbnail : null,
                    ];
                }
            }

            if ($notification->type == InvitedNotifications::class) {
                $invite = Invite::find(@$notification->data['invite_id']);
                if ($invite) {
                    $inviter     = $invite->inviter()->first();
                    $competition = $invite->competition()->first();
                    $game        = $competition ? $competition->game() : null;
                    $thumbnail   = null;
                    if ($game) {
                        $thumbnail = getImage($game->gamePictures, 0, 'sm-thumb');
                    }
                    if (empty($thumbnail) && $competition) {
                        $thumbnail = $competition->thumbnail();
                    }
                    $item['invite'] = [
                        'id'               => $invite->id,
                        'status'           => $invite->status,
                        'statusText'       => $invite->status(),
                        'isPending'        => $invite->status === 1,
                        'inviterName'      => $inviter ? (string) $inviter->displayName() : '',
                        'inviterAvatar'    => $inviter ? $inviter->avatar() : null,
                        'inviterUrl'       => $inviter ? $inviter->url() : null,
                        'competitionTitle' => $competition ? $competition->title : '',
                        'competitionUrl'   => $competition ? $competition->url() : null,
                        'gameName'         => $game ? $game->name() : '',
                        'thumbnail'        => $thumbnail ? (string) $thumbnail : null,
                    ];
                }
            }

            if ($action = $this->matchAction($notification)) {
                $item['matchAction'] = $action;
            }

            if ($notification->type == FollowRequestNotification::class) {
                $requesterId = (int) @$notification->data['requester_id'];
                $item['followRequest'] = [
                    'requesterId' => $requesterId,
                    'isPending'   => $requesterId && $this->user->hasPendingFollowRequestFrom($requesterId),
                ];
            }

            return $item;
        };

        $myNotifications = [];
        $announcements   = [];
        $unreadPersonalCount     = 0;
        $unreadAnnouncementCount = 0;

        foreach ($allNotifications as $notification) {
            $isAnnouncement = in_array($notification->type, $announcementTypes)
                || (@$notification->data['type'] === 'اطلاعیه')
                || (@$notification->data['type'] === 'اطلاعیه‌ها')
                || !empty($notification->data['is_announcement']);

            $formatted = $formatItem($notification);

            if ($isAnnouncement) {
                if (!$formatted['markedAsRead']) {
                    $unreadAnnouncementCount++;
                }
                if (count($announcements) < 12) {
                    $announcements[] = $formatted;
                }
            } else {
                if (!$formatted['markedAsRead']) {
                    $unreadPersonalCount++;
                }
                if (count($myNotifications) < 12) {
                    $myNotifications[] = $formatted;
                }
            }
        }

        $totalUnread = $this->user->unreadNotifications()
            ->whereIn('type', config('app.dashboard.notificationTypes', []))
            ->count();

        return response()->json([
            'ok'                      => true,
            'unreadCount'             => $totalUnread,
            'unreadPersonalCount'     => $unreadPersonalCount,
            'unreadAnnouncementCount' => $unreadAnnouncementCount,
            'personal'                => $myNotifications,
            'announcements'           => $announcements,
        ]);
    }
}

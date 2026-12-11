<?php

namespace App\Http\Controllers\Frontend;

use App\Events\PostUserTaged;
use App\Events\User\UserTweetTaged;
use App\Http\Controllers\Controller;
use App\Models\Medal;
use App\Models\Tweet;
use App\Models\User;
use App\Notifications\NewTweetProfile;
use App\Notifications\NewTweetProfileFlowers;
use App\Notifications\TweetReply;
use App\Rules\CleanHtml;
use App\Rules\Filtering;
use App\Services\UserReport\DTO\UserReportDTO;
use App\Services\AntiSpamService;
use App\Services\UserReport\Exceptions\InvalidReportStatusException;
use App\Services\UserReport\Interfaces\UserReportCommandInterface;
use App\Traits\RegistersViews;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ProfileController extends Controller
{
    use \App\Traits\CleanHtml;
    use RegistersViews;

    /**
     * @var false
     */
    private $action_for_wall;

protected UserReportCommandInterface $userReportCommandService;
    public function __construct(UserReportCommandInterface $userReportCommandService )
    {
        $this->userReportCommandService = $userReportCommandService;

    }

    public const TWEET_PER_PAGE = 4;
    public const FILE_TERMS     = [
        'audio' => [
            'mimes' => ['mp3', 'wav', 'ogg', 'm4a'],
            'max'   => 10240,
        ],
        'video' => [
            'mimes' => ['mp4', 'mkv', 'mov'],
            'max'   => 10240,
        ],
        'photo' => [
            'mimes' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
            'max'   => 2048,
        ],
    ];

    public function index($username, Request $request)
    {
        /** @var User $user */
        $user = User::where('username', $username)
            ->first();

        $profileGames = [];
        if($user){
            $profileGames = $user->profileGames()
                ->with('console')
                ->get();
        }



        if ($this->isInactive($request, $user)) {
            return redirect('/')->with('error', 'حساب کاربری این کاربر غیرفعال است.');
        }
        if ($this->youAreBlock($request, $user)) {
            return back();
        }

        $medals = $user->join('participants', function ($join) {
            $join->on('users.id', '=', 'participants.participant_id')
                ->where('participants.participant_type', '=', 'User');
        })->join('medals', function ($join) {
            $join->on('medals.participant_id', '=', 'participants.id')
                ->where('medals.type', '=', 'winner');
        })->where("users.id", $user->id);



        return view(
            'frontend.profile',
            [
                'user'          => $user,
                'wall_owner'    => $user,
                'profileGames'    => $profileGames,
                'isPrivate'     => $this->checkAccountIsPrivate($user),
                'socials'       => $user->socials()->take(4),
                'numberOfWins'  => $medals->count(),
                'winningMedals' => Medal::whereIn('id', $medals->take(4)->get('medals.id')->pluck('id'))->with('participant.participant')->get(),
                'tweets'        => $this->getTweetsHandler($request, $user),
                'fileTerms'     => $this->getFilesConfig(),
            ]
        );
    }

    public function actionHandler($username, Request $request)
    {
        $user = $this->getUser(['username' => $username]);
        if (auth()->user() && $request->user()->iAmInHisBlockList($user->id)) {
            return [
                'ok'  => false,
                'msg' => 'شما توسط این فرد بلاک شده اید',
            ];
        }
        if (!is_phone_active()) {
            return [
                'ok'  => false,
                'msg' => 'کاربرانی که در سایت موبایلشان تایید نشده امکان فعالیت در این بخش را ندارند',
            ];
        }


        $validator = Validator::make($request->all(), [
            'action' => ['required', 'string', 'in:tweets,new-tweet,delete-tweet,upload-tweet-media,upload-banner,upload-avatar,accept-tweet,add-report,toggle-comments'],
            'page'   => ['nullable', 'integer'],

        ]);
        if ($validator->fails()) {
            return [
                'ok'  => false,
                'msg' => $validator->errors()->first(),
            ];
        } else {
            $action                = $request->get('action');
            $this->action_for_wall = false;

            switch ($action) {
                case "tweets":
                    $this->action_for_wall = true;
                    return $this->getTweetsHandler($request, $user);
                    break;
                case "new-tweet":
                    $this->action_for_wall = true;
                    return $this->tweetHandler($request, $user);
                    break;
                case "accept-tweet":
                    $this->action_for_wall = true;
                    return $this->accept_tweet($request, $user);
                    break;
                case "delete-tweet":
                    $this->action_for_wall = true;
                    return $this->deleteTweetHandler($request, $user);
                    break;
                case "toggle-comments":
                    $this->action_for_wall = true;
                    return $this->toggleCommentsHandler($request);
                    break;
                case "upload-tweet-media":
                    $this->action_for_wall = true;

                    return $this->uploadTweetMediaHandler($request, $user);
                    break;
                case "upload-banner":
                    $this->action_for_wall = true;

                    return $this->uploadBanner($request, $user);
                    break;
                case "upload-avatar":
                    $this->action_for_wall = true;
                    return $this->uploadAvatar($request, $user);
                    break;
                case "add-report":
                    $this->action_for_wall = false;

                    return $this->addReport($request, $user);
                    break;

                default:
                    return [
                        'ok'  => false,
                        'msg' => 'اکشن مورد نظر یافت نشد',
                    ];
            }
        }
    }

    private function getUser($whereQuery)
    {
        $user = User::firstWhere($whereQuery);
        if (is_null($user)) {
            abort(404);
        }
        return $user;
    }

    private function uploadAvatar($request, $user)
    {
        if (!auth()->check()) {
            return [
                'ok'  => false,
                'msg' => 'ابتدا وارد حساب کاربری خود شوید',
            ];
        }
        $validator = Validator::make($request->all(), [
            'avatar' => ['required', 'file', 'mimes:png,jpeg,jpg', 'max:5120'],
        ]);
        $results = [];
        if ($validator->fails()) {
            $results['ok']  = false;
            $results['msg'] = $validator->errors()->first();
        } else {
            $media       = uploadMedia($request->file('avatar'), 'users');
            $meta        = auth()->user()->meta()->firstOrNew(['key' => 'avatar']);
            $meta->value = $media->id;
            $meta->save();
            $results['ok']              = true;
            $results['action_for_wall'] = $this->action_for_wall;
            $results['msg']             = 'تصویر آواتار با موفقیت آپدیت شد';
            $results['url']             = $media->url('small');
        }
        return $results;
    }

    private function uploadBanner($request, $user)
    {
        if (!auth()->check()) {
            return [
                'ok'  => false,
                'msg' => 'ابتدا وارد حساب کاربری خود شوید',
            ];
        }
        $validator = Validator::make($request->all(), [
            'banner' => ['required', 'file', 'mimes:png,jpeg,jpg', 'max:5120'],
        ]);
        $results = [];
        if ($validator->fails()) {
            $results['ok']  = false;
            $results['msg'] = $validator->errors()->first();
        } else {
            $media       = uploadMedia($request->file('banner'), 'users');
            $meta        = auth()->user()->meta()->firstOrNew(['key' => 'banner']);
            $meta->value = $media->id;
            $meta->save();
            $results['ok']  = true;
            $results['msg'] = 'تصویر بنر با موفقیت آپدیت شد';
            $results['url'] = $media->url('lg-banner');
        }
        return $results;
    }

    private function uploadTweetMediaHandler($request, $user)
    {
        if (!auth()->check()) {
            return [
                'ok'  => false,
                'msg' => 'ابتدا وارد حساب کاربری خود شوید',
            ];
        }

        $fileConfig = $this->getFilesConfig();

        // Validator (not $request->validate()): a thrown ValidationException becomes a
        // bare 422 that Laravel never logs, so the browser could only show a generic
        // "server error" instead of the reason the file was rejected.
        $validator = Validator::make($request->all(), [
            'type'      => ['required', 'string', 'in:text,video,audio,photo'],
            'audio'     => ['required_if:type,audio', 'file', 'mimes:' . implode(',', (array)$fileConfig['audio']['mimes']), 'max:' . (int)$fileConfig['audio']['max']],
            'video'     => ['required_if:type,video', 'file', 'mimes:' . implode(',', (array)$fileConfig['video']['mimes']), 'max:' . (int)$fileConfig['video']['max']],
            'photo'     => ['required_if:type,photo', 'file', 'mimes:' . implode(',', (array)$fileConfig['photo']['mimes']), 'max:' . (int)$fileConfig['photo']['max']],
            'parent_id' => ['nullable', 'integer', 'exists:tweets,id'],
        ]);
        if ($validator->fails()) {
            return [
                'ok'  => false,
                'msg' => $validator->errors()->first(),
            ];
        }

        $file = $request->file($request->get('type'));
        // PHP drops oversized uploads before Laravel sees them (upload_max_filesize /
        // post_max_size), leaving a file object that never landed on disk.
        if (is_null($file) || !$file->isValid()) {
            return [
                'ok'  => false,
                'msg' => 'فایل آپلود نشد؛ حجم آن از حد مجاز سرور بیشتر است (' . ini_get('upload_max_filesize') . ')',
            ];
        }

        try {
            $media = uploadMedia($file, 'tweets');
        } catch (Exception $e) {
            Log::error('Tweet media upload failed: ' . $e->getMessage());
            return [
                'ok'  => false,
                'msg' => 'خطا در ذخیره‌سازی فایل',
            ];
        }

        return [
            'ok'              => true,
            'success'         => true,
            'id'              => $media->id,
            'action_for_wall' => $this->action_for_wall,

            'url' => $media->url(),
        ];
    }

    private function tweetHandler($request, $user)
    {
        try {
            $this->validateAddTweet($request,$user);

            if ($request->get('parent_id')) {
                $replyTarget = Tweet::find($request->get('parent_id'));
                if ($replyTarget && $replyTarget->commentsClosed() && !$request->user()->isSuperAdmin()) {
                    return ['ok' => false, 'msg' => 'نظرات این پست بسته شده است'];
                }
            }

            $spam = app(AntiSpamService::class)->check('posts', $request, implode('|', [
                $user->id, $request->get('parent_id'), trim((string) $request->get('title')), trim((string) $request->get('text')), json_encode($request->get('hashtags', [])),
            ]));
            if (!$spam['ok']) return $spam;

            $type    = $request->get('type');
            $user_tags    = $request->get('user_tags');

            $publish = $this->canBePublish($user);


            $tweet = new Tweet([
                'from_id' => auth()->id(),
                'to_id'   => $user->id,
                'title'   => strip_tags($request->get('title')),
                'type'    => $type ?? 'text',
                'publish' => $publish,
                'comments_closed' => !$request->get('parent_id') && $request->boolean('comments_closed'),
            ]);

            $content['text'] = $request->get('text');
            $content['userTags'] = $user_tags;
            $content['hashtags'] = array_values(array_filter(array_map(
                fn($h) => preg_replace('/[^a-zA-Z0-9\x{0600}-\x{06FF}_]/u', '', ltrim($h, '#')),
                (array) $request->get('hashtags', [])
            )));




            if($request->get('media_id')){
                $media = $user->media()->firstWhere(['id' => $request->get('media_id')]);

                if (is_null($media) || !in_array($media->type, self::FILE_TERMS[$request->get('type')]['mimes'])) {
                    throw new Exception("فرمت فایل ارسالی مناسب نیست ");
                }
                $content[$request->get('type')] = $media->id ;
            }

            $tweet->content  = $content;



            DB::beginTransaction();
            try {
                $parentTweet = null;
                if ($request->get('parent_id')) {
                    $parentTweet = Tweet::find($request->get('parent_id'));
                    if (!is_null($parentTweet)) {
                        $tweet->parent_id = $parentTweet->id;
                        $tweet->to_id     = $parentTweet->to_id ?? $user->id;
                    }
                }

                $tweet->save();

                // اعلان‌ها بعد از ذخیره ارسال می‌شوند تا شناسه پست برای ساخت لینک موجود باشد
                if (!is_null($parentTweet)) {
                    if ($parentTweet->from_id != $tweet->from_id && $parentTweet->user) {
                        $parentTweet->user->notify(new TweetReply($tweet, $parentTweet, $user));
                    }
                }
                if (is_null($tweet->parent_id) && $tweet->from_id != $user->id) {
                    $user->notify(new NewTweetProfile($tweet, auth()->user(), $user));
                }

                $this->send_notif_for_all_followers($tweet, $user);

                DB::commit();

                $results['ok']              = true;
                $results['cmid']            = $tweet->id;
                $results['action_for_wall'] = $this->action_for_wall;
                $results['msg']             = 'پست با موفقیت ثبت شد';

            }
            catch (Exception $e) {
                DB::rollBack();
                $results['ok'] = false;
                $results['msg'] = 'خطا در ذخیره‌سازی پست: ' . $e->getMessage(); // More descriptive error
            }

        }
        catch (Exception $e){
            $results['ok']  = false;
            $results['msg'] = $e->getMessage();
        }

        return  $results ;


    }

    private function toggleCommentsHandler($request)
    {
        if (!auth()->check()) {
            return ['ok' => false, 'msg' => 'ابتدا وارد حساب کاربری خود شوید'];
        }
        $validator = Validator::make($request->all(), [
            'id' => ['required', 'integer', 'exists:tweets,id'],
        ]);
        if ($validator->fails()) {
            return ['ok' => false, 'msg' => $validator->errors()->first()];
        }
        $tweet = Tweet::find($request->get('id'));
        if (is_null($tweet) || $tweet->parent_id || (int) $tweet->from_id !== (int) auth()->id()) {
            return ['ok' => false, 'msg' => 'شما دسترسی تغییر نظرات این پست را ندارید'];
        }
        $tweet->comments_closed = !$tweet->comments_closed;
        $tweet->save();

        return [
            'ok'     => true,
            'closed' => $tweet->comments_closed,
            'msg'    => $tweet->comments_closed ? 'نظرات این پست بسته شد' : 'نظرات این پست باز شد',
        ];
    }

    private function deleteTweetHandler($request, $user)
    {
        if (!auth()->check()) {
            return [
                'ok'  => false,
                'msg' => 'ابتدا وارد حساب کاربری خود شوید',
            ];
        }
        $validator = Validator::make($request->all(), [
            'id' => ['required', 'integer', 'exists:tweets,id'],
        ]);
        $results = [];
        if ($validator->fails()) {
            $results['ok']  = false;
            $results['msg'] = $validator->errors()->first();
        } else {
            $tweet = Tweet::find($request->get('id'));
            if (is_null($tweet)) {
                $results['ok']  = false;
                $results['msg'] = 'پست مورد نظر یافت نشد';
            } else {
                if ($tweet->canDelete()) {
                    $tweet->delete();
                    $results['ok']              = true;
                    $results['action_for_wall'] = $this->action_for_wall;
                    $results['msg']             = 'پست مورد نظر با موفقیت حذف شد';
                } else {
                    $results['ok']  = false;
                    $results['msg'] = 'شما دسترسی حذف این پست را ندارید';
                }
            }
        }
        return $results;
    }

    private function getTweetsHandler($request, $user)
    {
        $page          = $request->filled('page') ? (int)$request->get('page') : 1;
        $attachedCommentId = (int) $request->get("did") ?? 0;

        $perPage       = self::TWEET_PER_PAGE;
        $skip          = $page * $perPage - $perPage;
        $myBlockedUser = [];
        if (auth()->check()) {
            $myBlockedUser = $request->user()->getAllMyBlockLists()->pluck('blocked_id');
        }
        $publish_type = 1;
        if (Auth::id() == $user->id) {
            $publish_type = 0;
        }

        $presentable = $user->tweets()
            ->where(function ($query) use ($publish_type) {
                if ($publish_type) {
                    $query->where(['publish' => '1'])->latest();
                }
            })
            ->whereNull('parent_id')
            ->whereNotIn('from_id', $myBlockedUser)->withCount('views');

        if ($publish_type == 0) {
            // $presentable->orderBy('publish', 'ASC'); // پست‌های منتشر نشده به ترتیب صعودی
        }

        $countAll = $presentable->orderBy('created_at', 'DESC')->count();

        // کامنت مشخص شده را جداگانه پیدا می‌کنیم
        $highlightedPresentable = null;
        if ($attachedCommentId) {
            $highlightedPresentable = $user->tweets()
                /*                ->where('publish', '1')*/
                ->where('id', $attachedCommentId) ->first();


            if ($highlightedPresentable) {
                $presentable->where('id',"!=" ,$attachedCommentId);
                $countAll--;
            }
        }

        $presentable->skip($skip)->take($perPage)->with('user');
        $presentableItems = $presentable->get()->map(function ($tweet) {
            /** @var Tweet $tweet */
            $this->registerView($tweet);
            return  $tweet->data();


        })
            ->reject(function ($item) {
                return is_null($item['html']);
            })->values();

        // اضافه کردن کامنت مشخص شده به اول لیست فقط برای صفحه اول
        if ($page == 1 && $highlightedPresentable) {
            $results['data'][] = $highlightedPresentable->data();
        }
        $items = array_merge($results['data'] ?? [], $presentableItems->toArray());



        return [
            'ok'           => true,
            'page'         => $page,
            'hasMore'      => (bool)($countAll > ($page * $perPage)),
            'renderedData' => $items
        ];
    }

    private function isInactive(Request $request, $user)
    {

        return  is_null($user) ||  $user->inactive;
    }
    private function youAreBlock(Request $request, $user)
    {
        if (!auth()->check()) {
            return false;
        }
        return $request->user()->iAmInHisBlockList($user->id);
    }

    private function checkAccountIsPrivate(User $user)
    {
        if (!isLogin()) {
            return  true;
        }
        $currentUser = Auth::id();

        if ($currentUser === $user->id || Auth::user()->isSuperAdmin()) {
            return  false;
        }



        //private wall
        if ($user->profile_visibility == User::PRIVATE_PROFILE && !$user->isFollower($currentUser)) {
            return  true;
            // return redirect()->route('login')
            //     ->with(['error'=>"پروفایل این کاربر خصوصی است برای مشاهده پروفایل باید وارد شده باشید "]);
        }
        return false;
    }

    private function accept_tweet(Request $request, $user)
    {
        if (!auth()->check()) {
            return [
                'ok'  => false,
                'msg' => 'ابتدا وارد حساب کاربری خود شوید',
            ];
        }
        $validator = Validator::make($request->all(), [
            'id' => ['required', 'integer', 'exists:tweets,id'],
        ]);
        $results = [];
        if ($validator->fails()) {
            $results['ok']  = false;
            $results['msg'] = $validator->errors()->first();
        } else {
            $tweet = $user->tweets()->firstWhere(['id' => $request->get('id')]);
            if (is_null($tweet)) {
                $results['ok']  = false;
                $results['msg'] = 'پست مورد نظر یافت نشد';
            } else {
                if (Auth::id() != $user->id) {
                    $results['ok']  = false;
                    $results['msg'] = 'شما دسترسی تایید این پست را ندارید';
                } else {
                    $tweet->publish = 1;
                    $tweet->save();
                    $results['ok']              = true;
                    $results['action_for_wall'] = $this->action_for_wall;
                    $results['msg']             = 'پست مورد نظر با موفقیت تایید شد';
                }
            }
        }
        return $results;
    }

    private function send_notif_for_all_followers($tweet, $user)
    {
        //Followers
        $liked = Auth::user()->likes()
            ->where(['action' => 'follow', 'likeable_type' => "User"])
            ->latest()->get();

        foreach ($liked as $Followers) {
            $userProfile = User::find($Followers->user_id);

            $userProfile->notify(new NewTweetProfileFlowers($tweet, $user, $userProfile));
        }
    }

    private function validateAddTweet($request, $user)
    {
        if (!auth()->check()) {
            throw new Exception('ابتدا وارد حساب کاربری خود شوید');
        }



        $validator = Validator::make($request->all(), [
            'title'     => ['nullable', 'string', 'max:255', new Filtering(), new CleanHTML()],
//            'type'      => ['required', 'string', 'in:text,video,audio,photo'],
            'text'      => ['nullable', 'string', 'max:10240', new Filtering(), new CleanHTML()],
            'media_id'  => ['nullable', 'string', 'max:255'],
            'parent_id' => ['nullable', 'string', 'exists:tweets,id'],
            'user_tags' => ['nullable','array'],
            'user_tags.*' => 'exists:users,username',
            'hashtags' => ['nullable','array','max:10'],
            'hashtags.*' => ['nullable','string','max:50']

        ]);
        $validator->sometimes('title', 'required_without:text', function ($input) {
            return empty($input->content);
        });
        $validator->sometimes('text', 'required_without:title', function ($input) {
            return empty($input->title);
        });
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }


    }

    private function canBePublish($user)
    {
        $publish = 0;
        if (Auth::id() == $user->id) {
            $publish = 1;
        }
        return $publish ;

    }

    private function getFilesConfig()
    {
        /** @var User $currentUserObject */
        $currentUserObject = auth()->user() ;

        if($currentUserObject and $currentUserObject->isVIP()){
            return [
                'audio' => [
                    'mimes' => ['mp3', 'wav', 'ogg', 'm4a'],
                    'max'   => 102400,
                ],
                'video' => [
                    'mimes' => ['mp4', 'mkv', 'mov'],
                    'max'   => 102400,
                ],
                'photo' => [
                    'mimes' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
                    'max'   => 4048,
                ],
            ];
        }
        return self::FILE_TERMS;


    }

    private function addReport(Request $request, $user)
    {

        if (!auth()->check()) {
            return [
                'ok'  => false,
                'msg' => 'ابتدا وارد حساب کاربری خود شوید',
            ];
        }

        $validator = Validator::make($request->all(), [
            'reportText' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'reportText.required' => 'لطفاً دلیل گزارش را بنویسید',
            'reportText.min'      => 'دلیل گزارش باید حداقل ۳ حرف باشد',
            'reportText.max'      => 'دلیل گزارش نمی‌تواند بیش از ۱۰۰۰ حرف باشد',
        ]);
        if ($validator->fails()) {
            return [
                'ok'  => false,
                'msg' => $validator->errors()->first(),
            ];
        }

        try {
            $data = new UserReportDTO(
                (int)$user->id,
                $request->input('reportText'),
                (int) Auth::id()
            );

            // Exactly one write: this used to be called twice, inserting the
            // report twice, and 'ok' was then set to true unconditionally so a
            // failed insert still reported success to the user.
            if (!$this->userReportCommandService->createReport($data)) {
                $results['ok']  = false;
                $results['msg'] = 'خطا در ثبت گزارش';
            } else {
                $results['ok']  = true;
                $results['msg'] = 'گزارش با موفقیت ثبت شد';
            }
        }
        catch (InvalidReportStatusException $e) {
            Log::warning('Invalid report status: ' . $e->getMessage());
            $results['ok'] = false;
            $results['msg'] = 'شما نمی‌توانید خودتان را گزارش کنید';
        }
        catch (QueryException $e) {
            Log::critical('Database query error: ' . $e->getMessage());
            $results['ok'] = false;
            $results['msg'] = 'خطا در ذخیره‌سازی : ' . $e->getMessage();
        }
        catch (Exception $e) {
            Log::error('Unexpected error: ' . $e->getMessage());
            $results['ok'] = false;
            $results['msg'] = 'خطا در ذخیره‌سازی : ' . $e->getMessage(); // More descriptive error
            //
        }
        return $results;


    }
}

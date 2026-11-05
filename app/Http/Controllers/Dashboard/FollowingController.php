<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Competition\Competition;
use App\Models\Game;
use App\Models\Tweet;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class FollowingController extends Controller
{
    private const FOLLOWING_PER_PAGE = 12;
    private const FOLLOWING_BLOGS_PER_PAGE = 9;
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

    //Following Tournaments
    public function followingCompetitions()
    {
        return view('frontend.dashboard.favorite-matches', [
            'user' => $this->user,
        ]);
    }

    public function followingBlogs()
    {
        return view('frontend.dashboard.favorite-blogs', [
            'user' => $this->user,
        ]);
    }

    //Ajax Following Tournaments
    public function ajaxFollowingCompetitions(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $result = [];
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
        } else {
            $result['currentPage'] = $page = $request->has('page') ? (int)$request->get('page') : 1;
            $result['perPage']     = self::FOLLOWING_PER_PAGE;
            $skip                  = ($page * self::FOLLOWING_PER_PAGE) - self::FOLLOWING_PER_PAGE;
            $type                  = morphName(Competition::class);



            $status    = (int)$request->get('status', 0 );
            $search    = $request->get('s', null);
            $type_show = (int)$request->get('type', 0 )  ;



            if ($type_show == 0) {
                $liked = $this->user->liked()
                    ->where(['action' => 'follow', 'likeable_type' => $type])
                    ->latest()
                    ->pluck('likeable_id');
            } else {
                //Followers
                $liked = $this->user->likes()
                    ->where(['action' => 'follow', 'likeable_type' => $type])
                    ->latest()
                    ->pluck('user_id');
            }


            $competitions = Competition::whereIn('id', $liked)
                ->where(['publish' => 1, 'is_public' => 1])
                ->when($status > 0, function ($query) use ($status) {
                    return $query->where('status', $status);
                })
                ->when($search > 0, function ($query) use ($search) {
                    return   $query->where('title', 'LIKE', "%$search%");
                });



            $result['countAll'] = $competitions->count();

            $result['type'] = $type;

            $result['competitions'] = $competitions->skip($skip)->take(self::FOLLOWING_PER_PAGE)->get()->map(function ($competition) {
                $game    = $competition->game();
                $creator = $competition->creator();
                return [
                    'id'        => $competition->id,
                    'thumbnail' => $competition->thumbnail(),
                    'title'     => $competition->title,
                    'url'       => $competition->url(),
                    'game'      => [
                        'name' => $game->name('en'),
                        'url'  => $game->url(),
                    ],
                    'creator' => [
                        'displayName' => $creator->displayName(),
                        'avatar'      => $creator->avatar('xs'),
                        'url'         => $creator->url(),
                    ],
                    'startAt'           => verta($competition->start_at)->format('Y/n/j'),
                    'capacity'          => $competition->capacity,
                    'remainingCapacity' => $competition->remainingCapacity(),
                    'filledCapacity'    => $competition->filledCapacity(),
                    'isOnline'          => (bool) $competition->is_online,
                    'price'             => (int) $competition->entry_price,
                ];
            });
        }
        return $result;
    }



    public function ajaxFollowingBlogs(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $result = [];
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
        } else {
            $result['currentPage'] = $page = $request->has('page') ? (int)$request->get('page') : 1;
            $result['perPage']     = self::FOLLOWING_BLOGS_PER_PAGE;
            $skip                  = ($page * self::FOLLOWING_BLOGS_PER_PAGE) - self::FOLLOWING_BLOGS_PER_PAGE;
            $type                  = morphName(BlogPost::class);




            $type_show = (int)$request->get('type') ?? 0;
            $search    = $request->get('s')         ?? 0;




            if ($type_show == 0) {
                $liked = $this->user->liked()
                    ->where('likeable_type', morphName(BlogPost::class))
                    ->with('likeable')
                    ->whereHasMorph('likeable', [BlogPost::class], function ($query) use ($search) {
                        if ($search) {
                            $query->where('title', 'LIKE', "%$search%");
                        }
                    });

                $blogs = $liked->get()->pluck('likeable')->where('publish', 1);


                /*
                 *
                 *
                 *        $liked = $this->user->liked()
                     ->where(['likeable_type' => morphName(BlogPost::class)])
                     ->with('likeable')
                     ->get();

                 $blogs = $liked->pluck('likeable')->where('publish', 1);

                 if ($search) {
                     $blogs = $blogs->filter(function ($blog) use ($search) {
                         return stripos($blog->title, $search) !== false;
                     });
                 }


                 *
                 *
                 *  $liked = $this->user->liked()
                     ->where(['likeable_type'=>morphName(BlogPost::class)])
                     ->with('likeable');



                 $blogs = $liked->pluck('likeable')->where('publish',1)
                     ->when($search, function ($query, $search) {
                         return $query->where('title', 'LIKE', "%$search%");
                     });*/
            } else {
                //Followers
                $followerUserId = $this->user->likes()->where('action', 'follow')->pluck('user_id')->toArray();
                $blogs          = BlogPost::whereHas('likes', function ($query) use ($followerUserId) {
                    $query->whereIn('user_id', $followerUserId)
                        ->where('action', 'save');
                })->where('publish', 1)
                ->when($search, function ($query, $search) {
                    return $query->where('title', 'LIKE', "%$search%");
                })
                 ->get();
            }



            $result['countAll'] = $blogs->count();

            $result['type']  = $type;
            $result['blogs'] = $blogs->skip($skip)->take(self::FOLLOWING_BLOGS_PER_PAGE)->map(function ($blog) {
                $creator = $blog->creator();
                return [
                    'id'        => $blog->id,
                    'thumbnail' => $blog->getImage('md-thumb'),
                    'title'     => $blog->title,
                    'url'       => $blog->url(),
                    'creator'   => [
                        'displayName' => $creator->displayName(),
                        'avatar'      => $creator->avatar('xs'),
                        'url'         => $creator->url(),
                    ],
                    'created_at' => verta($blog->created_at)->format('Y/n/j'),
                    'ago'        => verta($blog->created_at)->formatDifference(),
                    'category'   => optional($blog->categories()->first())->name,
                    'readingTime' => $blog->readingTime(),
                    'views'      => visits($blog)->count(),
                ];
            });
        }
        return $result;
    }

    //Ajax Saved User Posts (tweets bookmarked by the current user)
    public function ajaxSavedPosts(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => ['nullable', 'integer', 'min:1'],
            's'    => ['nullable', 'string', 'max:100'],
        ]);
        if ($validator->fails()) {
            return ['ok' => false, 'msg' => $validator->messages()->first()];
        }
        $page   = max(1, (int)$request->get('page', 1));
        $search = $request->get('s');
        $blockedRelationIds = $this->user->getBlockedRelationIds();

        $query = Tweet::whereHas('likes', function ($q) {
            $q->where(['user_id' => $this->user->id, 'action' => 'save']);
        })
            ->whereNotIn('from_id', $blockedRelationIds)
            ->when($search, function ($q, $search) {
                return $q->where('title', 'LIKE', "%$search%");
            });

        $countAll = $query->count();
        $posts    = $query->withCount('views')->latest('id')
            ->forPage($page, self::FOLLOWING_PER_PAGE)->get();

        return [
            'currentPage' => $page,
            'perPage'     => self::FOLLOWING_PER_PAGE,
            'countAll'    => $countAll,
            'html'        => $posts->isEmpty() ? '' : view('frontend.dashboard.partials.posts-feed', ['posts' => $posts])->render(),
        ];
    }

    //Following Users
    public function myFollowingUsers()
    {
        return view('frontend.dashboard.following-users', [
            'user'   => $this->user,
            'counts' => $this->friendCounts(),
        ]);
    }

    // Number of users I follow (0) and of users following me (1)
    private function friendCounts(): array
    {
        $type = morphName(User::class);

        $followed  = $this->user->liked()
            ->where(['action' => 'follow', 'likeable_type' => $type])
            ->pluck('likeable_id');
        $followers = $this->user->likes()
            ->where(['action' => 'follow', 'likeable_type' => $type])
            ->pluck('user_id');

        return [
            0 => User::whereIn('id', $followed)->where('type', '<>', 0)->count(),
            1 => User::whereIn('id', $followers)->where('type', '<>', 0)->count(),
        ];
    }

    //Ajax Following Users
    public function ajaxFollowingUsers(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $result = [];
        if ($validator->fails()) {
            $result['ok']  = false;
            $result['msg'] = $validator->messages()->first(); // نمایش اخرین خطا
        } else {
            $result['currentPage'] = $page = $request->has('page') ? (int)$request->get('page') : 1;
            $result['perPage']     = self::FOLLOWING_PER_PAGE;
            $skip                  = ($page * self::FOLLOWING_PER_PAGE) - self::FOLLOWING_PER_PAGE;
            $searchFiled = $request->get('s', null);

            $type = morphName(User::class);


            $type_show = (int)$request->get('type') ?? 0;


            if ($type_show == 0) {
                $liked = $this->user->liked()
                    ->where(['action' => 'follow', 'likeable_type' => $type])
                    ->latest()
                    ->pluck('likeable_id');
            } else {
                //Followers
                $liked = $this->user->likes()
                    ->where(['action' => 'follow', 'likeable_type' => $type])
                    ->latest()
                    ->pluck('user_id');
            }


            $users = User::whereIn('id', $liked)->where('type', '<>', 0);

            if ($searchFiled) {
                
                $users->where(function ($query) use ($searchFiled) {
                    $query->where('username', 'LIKE', "%$searchFiled%")
                        ->orWhere('fname', 'LIKE', "%$searchFiled%")
                        ->orWhere('lname', 'LIKE', "%$searchFiled%")
                        ->orWhere('displayName', 'LIKE', "%$searchFiled%");
                });
            }


            $result['countAll'] = $users->count();

            $result['type'] = $type;
            $result['counts'] = $this->friendCounts();

            $users = $users->skip($skip)->take(self::FOLLOWING_PER_PAGE)->get();

            // first onboarding favorite game of each user, loaded in one query
            $gameIds = $users->mapWithKeys(fn ($user) => [$user->id => $user->favoriteGameIds()[0] ?? null]);
            $games   = Game::whereIn('id', $gameIds->filter())->pluck('name', 'id');

            $result['html'] = $users->map(fn ($user) => view('frontend.dashboard.partials.friend-card', [
                'user'     => $user,
                'game'     => $games[$gameIds[$user->id]] ?? null,
                'follower' => $type_show === 1,
            ])->render())->implode('');
        }
        return $result;
    }

    //Remove a user from my followers
    public function removeFollower(Request $request)
    {
        $request->validate(['id' => ['required', 'integer']]);

        $removed = $this->user->likes()
            ->where(['action' => 'follow', 'user_id' => $request->id])
            ->delete();

        return $removed
            ? ['ok' => true, 'msg' => 'از دنبال شونده ها حذف شد']
            : ['ok' => false, 'msg' => 'این کاربر شما را دنبال نمی کند'];
    }
}

<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Competition\Competition;
use App\Models\Message;
use App\Models\Tweet;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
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

    public const FEED_PER_PAGE = 10;

    public function index()
    {
        $followedUserIds = $this->user->liked()
            ->where(['action' => 'follow', 'likeable_type' => 'User'])
            ->latest()
            ->pluck('likeable_id');

        $blockedRelationIds = $this->user->getBlockedRelationIds();

        $page = max(1, (int) request('page', 1));
        $posts = Tweet::whereIn('from_id', $followedUserIds->push($this->user->id)->unique()->values())
            ->whereNotIn('from_id', $blockedRelationIds)
            ->whereNull('parent_id')
            ->withCount('views')
            ->latest('id')
            ->forPage($page, self::FEED_PER_PAGE)
            ->get();

        // "مشاهده بیشتر" asks for one more page of posts only.
        if ($page > 1 && request()->ajax()) {
            return view('frontend.dashboard.partials.posts-feed', ['posts' => $posts]);
        }
        //get Suggestion Competitions
        $suggestions = Competition::where(['publish' => 1, 'is_public' => 1])
            ->orderBy('start_at', 'DESC')
            ->withCount('likes')
            ->orderBy('likes_count', 'DESC')
            ->take(2)
            ->get();

        /*
        $receivedChats = $this->user->chatReceived()->withCount(["messages"=>function($query){
            $query->where('seen', Message::UNREAD_MESSAGE);
        }])->get()->sum('messages_count');
        */




        $presentable = User::query()
            ->where('type', '<>', '0')->orderBy('rank', 'desc')->take(10)->get();

        // dd($presentable->toSql());


        $myCompetitions  = $this->user->competitions()->take(4)->get();
        $myParticipation = $this->user->participations()->with('competition')->take(6)->get();

        $suggestedUsers = User::whereNotIn('id', $followedUserIds)
            ->whereNotIn('id', $blockedRelationIds)
            ->where('id', '<>', $this->user->id)
            ->where('type', '<>', '0')
            ->inRandomOrder()
            ->take(4)
            ->get();

        return view('frontend.dashboard.dashboard', [
            'user'            => $this->user,
            'myCompetitions'  => $myCompetitions,
            'myParticipation' => $myParticipation,
            'suggestions'     => $suggestions,
            'posts'           => $posts,
            'players'         => $presentable,
            'suggestedUsers'  => $suggestedUsers,
        ]);
    }

    public const COMMENTS_PER_PAGE = 5;

    public function showTweet($id)
    {
        $user = $this->user;
        $tweet = Tweet::with(['user', 'to_user'])
            ->withCount('views')
            ->findOrFail($id);

        if (
            $tweet->from_id != $user->id
            && ($user->isOnYourBlockList($tweet->from_id) || $user->iAmInHisBlockList($tweet->from_id))
        ) {
            abort(404);
        }

        $page     = max(1, (int) request('page', 1));
        $replies  = $tweet->replies()
            ->with([
                'user',
                'replies.user',
                'replies.parent.user',
                'replies.replies.user',
                'replies.replies.parent.user',
                'replies.replies.replies.user',
                'replies.replies.replies.parent.user',
            ])
            ->latest('id')
            ->forPage($page, self::COMMENTS_PER_PAGE)
            ->get();

        if ($page > 1 && request()->ajax()) {
            return view('frontend.dashboard.partials.comments-feed', compact('replies'));
        }

        // Record a view (once per IP to avoid inflating counts on refresh)
        $ip = request()->ip();
        if (!$tweet->views()->where('ip', $ip)->exists()) {
            $tweet->views()->create(['ip' => $ip]);
            $tweet->views_count = ($tweet->views_count ?? 0) + 1;
        }

        $totalReplies    = $tweet->replies()->count();
        $myCompetitions  = $this->user->competitions()->take(2)->get();
        $myParticipation = $this->user->participations()->with('competition')->take(6)->get();
        $players = User::query()
            ->where('type', '<>', '0')->orderBy('rank', 'desc')->take(10)->get();

        return view('frontend.dashboard.tweet', compact('tweet', 'replies', 'totalReplies', 'user', 'myCompetitions', 'myParticipation', 'players'));
    }
}

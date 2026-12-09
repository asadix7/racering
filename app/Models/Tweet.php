<?php

namespace App\Models;

use App\Models\Competition\Competition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Enums\TweetTypes;

class Tweet extends Model
{
    use HasFactory;
    protected $table    = 'tweets';
    public $timestamps  = true;
    protected $fillable = [
        'id',
        'from_id',
        'to_id',
        'reply_id',
        'type',
        'title',
        'content',
        'publish',
        'created_at',
        'updated_at',
        'parent_id',
        'repost_id',
        'comments_closed',
    ];
    protected $casts = [
        'comments_closed' => 'boolean',
        'content' => 'array',
            'type' => TweetTypes::class,
    ];

    public function scopeVisibleOnWallTo(Builder $query, User $viewer): Builder
    {
        $blockedIds = $viewer->getBlockedRelationIds();

        $query->whereNotIn('from_id', $blockedIds)
            ->whereNotIn('to_id', $blockedIds)
            ->where(fn (Builder $post) => $post->where('publish', 1)->orWhere('to_id', $viewer->id));

        if (!$viewer->isSuperAdmin()) {
            $query->whereHas('to_user', function (Builder $wall) use ($viewer) {
                $wall->where('profile_visibility', '<>', User::PRIVATE_PROFILE)
                    ->orWhereNull('profile_visibility')
                    ->orWhere('users.id', $viewer->id)
                    ->orWhereHas('likes', fn (Builder $follows) => $follows
                        ->where('user_id', $viewer->id)->where('action', 'follow'));
            });
        }

        return $query;
    }

    public function repostOf()
    {
        return $this->belongsTo(Tweet::class, 'repost_id');
    }

    public function reposts()
    {
        return $this->hasMany(Tweet::class, 'repost_id');
    }

    public function media()
    {
        return $this->type ? Media::firstWhere(['id' => @$this->content[$this->type->value]]) : null;
    }
    public function competition()
    {
        return Competition::firstWhere(['id' => @$this->content['competition_id']]);
    }
    public function time()
    {
        return verta($this->created_at);
    }
    public function user()
    {
        return $this->belongsTo(User::class, 'from_id');
    }
    public function to_user()
    {
        return $this->belongsTo(User::class, 'to_id');
    }
    public function canDelete()
    {
        return in_array(auth()->id(), [$this->from_id, $this->to_id]) || isAdmin();
    }
    public function likes()
    {
        return $this->morphMany(Like::class, 'likeable');
    }

    public function reports()
    {
        return $this->morphMany(\App\Models\ReportComment::class, 'reportable');
    }

    public function report()
    {
        try {
            $login_user = auth()->user()->id ?? 0;
            return \App\Models\ReportComment::where([
                'reportable_type' => self::class,
                'reportable_id' => $this->id,
                'user_id' => $login_user
            ])->count();
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function data($loadReplies = true, $repliesPerPage = 5)
    {
        $repliesData = [];

        // اگر نیاز به بارگذاری پاسخ‌ها باشد
        if ($loadReplies) {
            $repliesData =   $this->getReplies($repliesPerPage);
        }

        return [
            'type'            => $this->type,
            'tweetID'            => $this->id,
            'action_for_wall' => $this->action_for_wall,
            'html'            => $this->render(),
            'replies'         => $repliesData, // پاسخ‌ها
            'hasMoreReplies'  => $this->replies()->count() > 0,
        ];
    }

    public function render()
    {
        $data = [
            'tweet'      => $this,
            "wall_owner" => $this->to_id,
            'user'       => $this->user()->first(),
            'time'       => $this->time(),
        ];

        switch ($this->type->value) {
            case "text":
                return view('frontend.layouts.tweets.text', $data)->render();
                break;
            case "audio":
                return view('frontend.layouts.tweets.audio', $data)->render();
                break;
            case "video":
                return view('frontend.layouts.tweets.video', $data)->render();
                break;
            case "photo":
                return view('frontend.layouts.tweets.photo', $data)->render();
                break;
            case "repost":
                $original = $this->repostOf;
                if (is_null($original)) return null;
                $data['original'] = $original;
                return view('frontend.layouts.tweets.repost', $data)->render();
                break;
            case "competition":
                $competition = $this->competition();
                if (is_null($competition)) {
                    return null;
                }
                $data['competition'] = $competition;

                if (!empty($this->content['is_ended'])) {
                    return view('frontend.layouts.tweets.champion', $data)->render();
                }

                return view('frontend.layouts.tweets.competition', $data)->render();
                break;
            default:
                return null;
        }
    }

    public function replies()
    {
        return $this->hasMany(Tweet::class, 'parent_id')->withCount(['likes' => function ($q) {
            $q->where(['action' => 'like']);
        }])->orderByDesc('likes_count');
    }


    public function parent()
    {
        return $this->belongsTo(Tweet::class, 'parent_id');
    }

    /** The top-level post this tweet belongs to (itself when it is not a reply). */
    public function rootTweet(): Tweet
    {
        $root = $this;
        $guard = 0;
        while ($root->parent_id && $guard++ < 20) {
            $parent = Tweet::find($root->parent_id);
            if (!$parent) {
                break;
            }
            $root = $parent;
        }
        return $root;
    }

    public function commentsClosed(): bool
    {
        return (bool) $this->rootTweet()->comments_closed;
    }

    public function getReplies($repliesPerPage = 30)
    {
        $replies = $this->replies()
            ->skip(0)
            ->take($repliesPerPage)
            ->get();

        $repliesData = $replies->map(function ($reply) {
            return $reply->data();
        })->toArray();

        return $repliesData;
    }



    public function url()
    {
        return $this->user->url();
    }


    protected static function boot()
    {
        parent::boot();

        // تعریف رویداد 'deleting' برای مدل Tweet
        static::deleting(function ($tweet) {
            // ایجاد یک رکورد در جدول Activity برای ذخیره اطلاعات مربوط به حذف پستر
            Activity::create([
                'user_id'  => auth()->id(),
                'activity' => $tweet->tojson(),
                'section'  => 'tweets',
            ]);
        });
    }

    public function getTotalRepliesCount()
    {
        // تعداد پاسخ‌های پست اصلی
        $repliesCount = $this->replies()->count();

        // تعداد پاسخ‌های پست اصلی و پاسخ‌های ارتباطی آن
        $totalRepliesCount = $repliesCount;

        // افزودن تعداد پاسخ‌های هر مرحله به تعداد کل پاسخ‌ها
        foreach ($this->replies as $reply) {
            $replyRepliesCount = $reply->replies()->count();
            $totalRepliesCount += $replyRepliesCount;
        }

        return $totalRepliesCount;
    }
    public function views()
    {
        return $this->morphMany(View::class, 'viewable');
    }

    public function formattedViewsCount(): string
    {
        $count = $this->views_count ?? $this->views()->count();
        if ($count >= 1_000_000) return round($count / 1_000_000, 1) . 'M';
        if ($count >= 1_000)     return round($count / 1_000, 1) . 'k';
        return (string) $count;
    }
}

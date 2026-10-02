<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Comment extends Model
{
    use HasFactory;
    protected $table    = 'comments';
    public $timestamps  = true;
    protected $fillable = [
        'id',
        'user_id',
        'parent_id',
        'title',
        'content',
        'user_tags',
        'publish',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'user_tags' => 'array',
    ];

    public function commentable()
    {
        return $this->morphTo('commentable');
    }

    public function title()
    {
        return is_null($this->title) ? Str::limit($this->content, 20) : $this->title;
    }
    public function data()
    {
        $login_user = auth()->user()->id ?? 0;

        $user = $this->user()->first();
        $time = verta($this->created_at);
        $data = [
            'id'   => $this->id,
            'user' => [
                'name'     => $user->displayName(),
                'id'     => $user->id,
                'url'      => $user->url(),
                'avatar'   => $user->avatar(),
                'blueTick' => $user->blueTick() ? '<i class="icon-blue-tick"></i>' : '',
            ],
            'likes'     => $this->likes()->where(['action' => 'like'])->count(),
            'liked'     => has_like($this, true, 'like'),
            'dislikes'  => $this->likes()->where(['action' => 'dislike'])->count(),
            'disliked'  => has_like($this, true, 'dislike'),
            'report'    => $this->reportcomments()->where('user_id', $login_user)->count(),
            'title'     => $this->title,
            'content'   => $this->content,
            'user_tags' => $this->user_tags,
            'parent_id' => $this->parent_id,
            'canDelete' => $this->canDelete(),
            'date'      => [
                'day'   => $time->format('%d'),
                'month' => $time->format('%B'),
                'year'  => $time->format('%Y'),
            ],
        ];

        if (!is_null($replies = Comment::where('parent_id', $this->id)->where('publish', '1')->get())) {
            $data['replies'] = $replies->map(function ($reply) {
                return $reply->data();
            });
        }
        return $data;
    }
    public function replies()
    {
        return $this->hasMany(Comment::class, 'parent_id', 'id')->where('publish', '1');
    }


    public function depth($depth = 1)
    {
        if (is_null($this->parent_id)) {
            return $depth;
        } else {
            return Comment::firstWhere('id', $this->parent_id)->depth($depth + 1);
        }
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function likes()
    {
        return $this->morphMany(Like::class, 'likeable');
    }
    public function reportcomments()
    {
        return $this->morphMany(ReportComment::class, 'reportable');
    }

    public function reports()
    {
        return $this->morphMany(ReportComment::class, 'reportable');
    }


    public function comment_type()
    {
        $name = $this->commentable_type;

        switch ($this->commentable_type) {
            case "BlogPost":
                $name = ' مجله خبری';
                break;
            case "Competitions":
                $name = 'مسابقه';
                break;
            default:
                $name = $this->commentable_type;
                break;
        }
        return $name;
    }

    public function comment_link()
    {
        $name        = $this->commentable_type;
        $link        = '';
        $commentable = $this->commentable; // بازیابی مدل مرتبط با کامنت


        switch ($this->commentable_type) {
            case "BlogPost":
                $link = route('blog.single', $commentable->slug ?? "");
                break;
            case "Competitions":
                $link = route('competitions.single', $commentable->slug ?? "");

                break;
            default:
                $name = $this->commentable_type ?? "";
                break;
        }


        return $link;
    }



    protected static function boot()
    {
        parent::boot();

        // تعریف رویداد 'deleting' برای مدل Tweet
        static::deleting(function ($comment) {
            // ایجاد یک رکورد در جدول Activity برای ذخیره اطلاعات مربوط به حذف پستر
            Activity::create([
                'user_id'  => auth()->id(),
                'activity' => $comment->tojson(),
                'section'  => $comment->commentable_type,
            ]);
        });
    }

    public function adminLink()
    {
        return  route('admin.comments',["id"=>$this->id]);
    }

    public function canDelete()
    {
        return in_array(auth()->id(), [$this->user_id,]) || isAdmin();

    }





}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BlogPost extends Model
{
    use HasFactory;
    protected $table            = 'blog_posts';
    public const EXCERPT_LENGTH = 150;
    public $timestamps          = true;
    protected $fillable         = [
        'id',
        'title',
        'slug',
        'user_id',
        'postPictures',
        'content',
        'user_tags',
        'excerpt',
        'publish',
        'active_comments',
        'active_slider',
        'has_video',
        'created_at',
        'updated_at',
    ];
    protected $casts = [
        'postPictures' => 'array',
        'user_tags'    => 'array',
    ];
    public function getUserTagsAttribute($value)
    {

        return $value ? json_decode($value, true) : [];
    }
    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    public function title()
    {
        return Str::limit($this->title, 100);
    }
    public function meta()
    {
        return $this->morphMany(Meta::class, 'metable');
    }
    public function likes()
    {
        return $this->morphMany(Like::class, 'likeable');
    }

    public function rateCount()
    {
        return $this->likes()->where('action', 'rate')->count();
    }
    public function rateAverage()
    {
        return round($this->likes()->where('action', 'rate')->pluck('value')->avg(), 2);
    }
    public function excerpt()
    {
        return $this->excerpt ?? Str::limit(self::plainText($this->content), self::EXCERPT_LENGTH);
    }
    public function getExcerptAttribute($value)
    {
        if (is_null($value)) {
            return null;
        }

        // Older excerpts may have been cut in the middle of an entity, e.g. "&zw..."
        return self::plainText(preg_replace('/&#?[a-z0-9]*(?=\.\.\.$)/i', '', $value));
    }
    /**
     * Strips tags and decodes entities such as &zwnj; / &nbsp; so they don't show up literally after Blade escaping.
     */
    public static function plainText(?string $html): string
    {
        $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text) ?? $text);
    }
    public function creator()
    {
        return $this->hasOne(User::class, 'id', 'user_id')->first();
    }
    /**
     * A post counts as a video when it is flagged in the admin panel or
     * belongs to the video category chosen in the theme options.
     */
    public function isVideo(): bool
    {
        if ($this->has_video) {
            return true;
        }
        $videoCategoryId = config('app.theme.blog.videoCategory');
        if (!$videoCategoryId) {
            return false;
        }

        return $this->categories->contains('id', (int) $videoCategoryId);
    }
    public function scopeVideos($query)
    {
        $videoCategoryId = config('app.theme.blog.videoCategory');

        return $query->where(function ($q) use ($videoCategoryId) {
            $q->where('has_video', 1);
            if ($videoCategoryId) {
                $q->orWhereHas('categories', fn ($c) => $c->where('categories.id', $videoCategoryId));
            }
        });
    }
    public function readingTime()
    {
        return estimatedReadingTime($this->content, false, true);
    }
    public function url()
    {
        return route('blog.single', $this->slug);
    }
    public function lastUpdate()
    {
        $time = is_null($this->updated_at) ? $this->created_at : $this->updated_at;
        $v    = verta($time);
        return $v->format('l j %B %Y');
    }

    public function visits()
    {
        return visits($this);
    }
    public function categories()
    {
        return $this->morphToMany(Category::class, 'categorizable');
    }
    public function thumbnail()
    {
        $thumbnail = $this->meta()->with('media')->firstWhere(['key' => 'thumbnail']);

        if (is_null($thumbnail) || is_null($thumbnail->media)) {
            $thumbnail = Media::firstWhere(['id' => 'default-competitions']);
        } else {
            $thumbnail = $thumbnail->media;
        }
        return $thumbnail;
    }
    public function tags()
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }
    public function relatedGames()
    {
        return $this->morphedByMany(Game::class, 'blog_postable');
    }

    public function getUserTagsData()
    {
        $userTags = $this->user_tags;

        if (empty($userTags) || !is_array($userTags)) {
            return [];
        }

        $users = User::whereIn('username', $userTags)->get();

        // آماده‌سازی آرایه خروجی
        $userData = $users->map(function ($user) {
            return [
                'id'          => $user->id,
                'username'    => $user->username,
                'displayName' => $user->displayName(),
                'avatar'      => $user->avatar(),
                'url'         => $user->url(),
                'type'        => 'user',
            ];
        });

        return $userData->toArray();
    }


    public function getImage($size = 'thumb')
    {
        $thumbnailUrl = $this->thumbnail()->url($size);

        if (str_contains($thumbnailUrl, 'default-thumbnail')) {
            return getImage($this->postPictures, 0, $size);
        }

        return $thumbnailUrl;
    }

}




<?php

namespace App\Models;

use App\Models\Competition\Competition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Game extends Model
{
    use HasFactory;
    protected $table            = 'games';
    public const EXCERPT_LENGTH = 150;
    public $timestamps          = true;
    protected $fillable         = [
        'id',
        'name',
        'faName',
        'publish',
        'slug',
        'excerpt',
        'content',
        'gamePictures',
        'rankingData',
        'user_id',
        'created_at',
        'updated_at',
    ];
    // Team settings are not part of the existing public API contract.
    protected $hidden = ['teams_enabled', 'team_membership_conditions'];

    protected $casts = [
        'gamePictures' => 'array',
        'rankingData'  => 'array',
        'teams_enabled' => 'boolean',
    ];
    /** Existing first-original artwork convention, without a fabricated default image. */
    public function coverUrl(): ?string
    {
        $path = data_get($this->gamePictures, '0.original');

        return is_string($path) && filled($path) ? (getImage($this->gamePictures, 0) ?: null) : null;
    }

    public function visits()
    {
        return visits($this);
    }
    public function url()
    {
        return route('games.single', $this->slug);
    }
    public function excerpt()
    {
        return (is_null($this->excerpt) ? \Illuminate\Support\Str::limit(strip_tags($this->content), self::EXCERPT_LENGTH) : $this->excerpt);
    }
    public function consoles()
    {
        return $this->morphToMany(Console::class, 'consolable');
    }
    public function name($type = 'fa')
    {
        if ($type == 'fa') {
            return $this->faName ?: $this->name;
        } else {
            return $this->name ?: $this->faName;
        }
    }
    public function categories()
    {
        return $this->morphToMany(Category::class, 'categorizable');
    }
    public function tags()
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }
    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    public function competitions()
    {
        return $this->hasMany(Competition::class);
    }
    public function players()
    {
        return User::query()
            ->whereHas('meta', function ($q) {
                $q->where('key', "Game_Rank_{$this->id}")
                    ->where('value', '>', 0);
            })
            ->addSelect([
                'rank' => Meta::select(DB::raw('MAX(CAST(value AS UNSIGNED))'))
                    ->whereColumn('meta.metable_id', 'users.id')
                    ->where('key', "Game_Rank_{$this->id}")
            ])
            ->orderByDesc('rank');
    }
    public function events()
    {
        return $this->hasMany(Event::class);
    }
    public function relatedPosts()
    {
        return $this->morphToMany(BlogPost::class, 'blog_postable');
    }
    public function meta()
    {
        return $this->morphMany(Meta::class, 'metable');
    }
    public function rules()
    {
        $rules = $this->meta()->firstWhere(['key' => 'defaultRules']);
        return is_null($rules) ? null : $rules->value;
    }
    //new
    public function users()
    {
        return $this->hasMany(UserProfileGame::class);
    }

    public function htmlTag($size = null)
    {
        $imageUrl =  getImage($this->gamePictures,0,$size);
        return '<img alt="' . $this->excerpt . '" src="' . $imageUrl . '">';
    }


}

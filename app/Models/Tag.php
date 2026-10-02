<?php

namespace App\Models;

use App\Models\Competition\Competition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{
    use HasFactory;
    protected $table    = 'tags';
    public $timestamps  = true;
    protected $fillable = [
        'id',
        'slug',
        'name',
        'created_at',
        'updated_at',
    ];
    public function setNameAttribute($name)
    {
        $slug = slugify($name);
        if (is_null(Tag::firstWhere('slug', $slug))) {
            $this->attributes['slug'] = $slug;
        } else {
            $existingCount            = Tag::where('slug', 'LIKE', $slug . '-%')->count() + 1;
            $this->attributes['slug'] = $slug . '-' . $existingCount;
        }
        $this->attributes['name'] = $name;
    }

    public function games()
    {
        return $this->morphedByMany(Game::class, 'taggable');
    }
    public function competitions()
    {
        return $this->morphedByMany(Competition::class, 'taggable');
    }
    public function blogPosts()
    {
        return $this->morphedByMany(BlogPost::class, 'taggable');
    }


    public function url()
    {
        return route('tag', $this->slug);
    }

}

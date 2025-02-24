<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasFactory;
    protected $table            = 'pages';
    public const EXCERPT_LENGTH = 150;
    public $timestamps          = true;
    protected $fillable         = [
        'id',
        'title',
        'slug',
        'pagePictures',
        'content',
        'excerpt',
        'is_custom',
        'publish',
        'user_id',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'pagePictures' => 'array',
    ];

    public function visits()
    {
        return visits($this);
    }
    public function url()
    {
        return route('pages', $this->slug);
    }
    public function user()
    {
        return $this->belongsToMany(User::class);
    }
    public function tags()
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }
}

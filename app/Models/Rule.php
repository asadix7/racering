<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Rule extends Model
{
    use HasFactory;
    public const EXCERPT_LENGTH = 170;
    protected $table            = 'rules';
    public $timestamps          = true;

    protected $fillable = [
        'id',
        'slug',
        'title',
        'content',
        'user_id',
        'status',
        'created_at',
        'updated_at',
    ];
    public function visits()
    {
        return visits($this);
    }
    public function likes()
    {
        return $this->morphMany(Like::class, 'likeable');
    }
    public function excerpt()
    {
        return \Illuminate\Support\Str::limit(preg_replace("/&#?[a-z0-9]+;/i", "", strip_tags($this->content)), self::EXCERPT_LENGTH);
    }
    public function creator()
    {
        return $this->hasOne(User::class, 'id', 'user_id')->first();
    }
    public function url()
    {
        return route('rules.single', $this->slug);
    }
    public function tags()
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }
}

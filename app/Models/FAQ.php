<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FAQ extends Model
{
    use HasFactory;
    public const EXCERPT_LENGTH = 170;
    public const ACCEPT_STATUS  = 2;
    protected $table            = 'faq';
    public $timestamps          = true;

    protected $fillable = [
        'id',
        'slug',
        'question',
        'answer',
        'user_id',
        'responder_id',
        'status',
        'important',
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
        return \Illuminate\Support\Str::limit(preg_replace("/&#?[a-z0-9]+;/i", "", strip_tags($this->answer)), self::EXCERPT_LENGTH);
    }
    public function sender()
    {
        return $this->hasOne(User::class, 'id', 'user_id')->first();
    }
    public function responder()
    {
        return $this->hasOne(User::class, 'id', 'responder_id')->first();
    }
    public function categories()
    {
        return $this->morphToMany(Category::class, 'categorizable');
    }
    public function tags()
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }
    public function url()
    {
        return route('faq.single', $this->slug);
    }
}

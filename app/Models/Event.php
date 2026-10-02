<?php

namespace App\Models;

use App\Models\Competition\Competition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;
    protected $table            = 'events';
    public const EXCERPT_LENGTH = 150;
    public $timestamps          = true;
    protected $fillable         = [
        'id',
        'user_id',
        'title',
        'eventPicture',
        'content',
        'excerpt',
        'tags',
        'slug',
        'created_at',
        'updated_at',
    ];
    protected $casts = [
        'eventPicture' => 'array',
        'tags'         => 'array',
    ];

    public function visits()
    {
        return visits($this);
    }
    public function url()
    {
        return route('events.single', $this->slug);
    }
    public function meta()
    {
        return $this->morphMany(Meta::class, 'metable');
    }
    public function thumbnail()
    {
        $thumbnail = $this->meta()->with('media')->firstWhere(['key' => 'thumbnail']);
        if (is_null($thumbnail) || is_null($thumbnail->media)) {
            $thumbnail = Media::firstWhere(['id' => 'default-events']);
        } else {
            $thumbnail = $thumbnail->media;
        }
        return $thumbnail;
    }
    public function creator()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }
    public function competitions()
    {
        return $this->hasMany(Competition::class, 'event_id');
    }
    public function progress()
    {
        $competitions = $this->competitions();
        $compeleted   = $competitions->where('status', 4);
        return "{$compeleted->count()}/{$competitions->count()}";
    }
}

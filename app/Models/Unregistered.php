<?php

namespace App\Models;

use App\Models\Competition\Competition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Unregistered extends Model
{
    use HasFactory;
    public $timestamps = true;
    public $table      = "unregistered_users";

    protected $fillable = [
        'id',
        'name',
        'email',
    ];

    public function meta()
    {
        return $this->morphMany(Meta::class, 'metable');
    }
    public function participatedCompetitions()
    {
        return $this->morphToMany(Competition::class, 'participant');
    }
    public function participations()
    {
        return $this->morphMany(Participant::class, 'participant');
    }


    public function countParticipators()
    {
        return $this->competitions()->withCount('participants')->get()->pluck('participants_count')->reduce(function ($carry, $item) {
            return $carry + $item;
        }, 0);
    }
    public function avatar($type = 'small')
    {
        $avatar = "https://www.gravatar.com/avatar/" . md5(strtolower(trim($this->email))) . "?d=mp";
        $size   = config("app.media.user.cropSizes.{$type}");
        if (!is_null($size)) {
            $avatar .= "&s={$size['w']}";
        }
        return $avatar;
    }
    public function displayName()
    {
        return $this->name;
    }
    public function url()
    {
        return 'javascript:void(0)';
    }
    public function blueTick()
    {
        return false;
    }
    public function tickIcon(string $extraClass = ''): string
    {
        return '';
    }
    public function username()
    {
        return null;
    }
}

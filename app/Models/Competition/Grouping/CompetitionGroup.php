<?php

namespace App\Models\Competition\Grouping;

use App\Models\Competition\Competition;
use App\Models\Participant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompetitionGroup extends Model
{
    use HasFactory;


    protected $fillable = [
        'group_name',
        'competition_id',
    ];

    public function competition()
    {
        return  $this->belongsTo(Competition::class);
    }

    public function participants()
    {
        return $this->belongsToMany(Participant::class, "participant_group", "group_id", "participant_id")
            ->withPivot('allow_to_go_next_step', 'updated_at', 'user_id', 'rank')
             ->with("user");
    }

    public function matches()
    {
        return $this->hasMany(GroupMatch::class, "group_competition_id");
    }

    public function scopeWithNextStepParticipants($query)
    {
        return $query->with(['participants' => function ($query) {
            $query->wherePivot('allow_to_go_next_step', 1);
        }]);
    }

}

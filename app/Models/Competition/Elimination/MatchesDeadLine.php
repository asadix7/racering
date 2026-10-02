<?php

namespace App\Models\Competition\Elimination;

use App\Models\Competition\Competition;
use App\Models\Concerns\UsesUuid;
use App\Models\Meta;
use App\Models\Participant;
use App\Models\Traits\MatchModelTrait;
use Illuminate\Database\Eloquent\Model;

class MatchesDeadLine extends Model
{


    public $table      = 'matches_step_dead_line';
    public $timestamps = true;

    protected $fillable = [
        'id',
        'competition_id',
        'step',
        'end_at',
        'created_at',
        'updated_at',
    ];
    protected $guarded = [];

    public function competition()
    {
        return $this->belongsTo(Competition::class);
    }

    public function step()
    {
        return $this->step;
    }

    public function haveDeadLine(int $step)
    {
        return $this->where("step",$step)->first()->end_at;
    }



}

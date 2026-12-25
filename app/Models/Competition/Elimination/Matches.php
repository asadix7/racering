<?php

namespace App\Models\Competition\Elimination;

use App\Models\Concerns\UsesUuid;
use App\Models\Meta;
use App\Models\Participant;
use App\Models\Traits\MatchModelTrait;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property int $competition_id
 * @property string|null $host_id
 * @property string|null $guest_id
 * @property string|int|null $host_score
 * @property string|int|null $guest_score
 * @property string|null $start_at
 * @property string|null $end_at
 * @property-read Participant|null $host
 * @property-read Participant|null $guest
 * @property-read \App\Models\Competition\Competition|null $competition
 */
class Matches extends Model
{
    use UsesUuid;
    use MatchModelTrait;


    public $table      = 'matches';
    public $timestamps = true;

    protected $fillable = [
        'id',
        'competition_id',
        'step',
        'host_id',
        'host_type',
        'host_score',
        'guest_id',
        'guest_type',
        'guest_score',
        'winner',
        'status',
        'start_at',
        'end_at',
        'is_final',
        'is_third_place',
        'created_at',
        'updated_at',
        'should_finish_at',
    ];
    protected $guarded = [];



    public function host()
    {
        return $this->belongsTo(Participant::class, 'host_id')->with('participant');
    }

    public function guest()
    {
        return $this->belongsTo(Participant::class, 'guest_id')->with('participant');
    }

    public function meta()
    {
        return $this->morphMany(Meta::class, 'metable');
    }

    // Use these 3 function in your conditions



    /* public function host(){
         return $this->hasOne(Participant::class,'id','host_id')->with('participant');
     }
     public function guest(){
         return $this->hasOne(Participant::class,'id','guest_id')->with('participant');
     }*/

    public function step()
    {
        return $this->step;
    }



    public function isFinal()
    {
        return (bool)$this->is_final;
    }
}

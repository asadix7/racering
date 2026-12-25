<?php

namespace App\Models\Competition\Leauge;

use App\Models\Participant;
use App\Models\Traits\MatchModelTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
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
 * @property-read LeagueWeek|null $leagueWeeks
 */
class LeagueMatch extends Model
{
    use HasFactory;
    use MatchModelTrait;

    // protected $table = "group_matches";


    protected $fillable = [
        'competition_id',
        'league_weeks_id',
        'host_id',
        'host_score',
        'guest_id',
        'guest_score',
        'winner',
        'status',
        'start_at',
        'end_at',
    ];

    public function leagueWeeks()
    {
        return $this->belongsTo(LeagueWeek::class, "league_weeks_id");
    }
    public function host()
    {
        return $this->belongsTo(Participant::class, "host_id")->with('participant');
    }
    public function guest()
    {
        return $this->belongsTo(Participant::class, "guest_id")->with('participant');
    }
    public function step()
    {
        return 1;
    }
    public function isFinal()
    {
        return true;
    }
}

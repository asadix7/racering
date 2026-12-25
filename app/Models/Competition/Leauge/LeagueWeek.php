<?php

namespace App\Models\Competition\Leauge;

use App\Models\Competition\Competition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeagueWeek extends Model
{
    use HasFactory;


    protected $fillable = [
        'week',
        'competition_id',
        'start_at',
        'end_at',
    ];

    public function competition()
    {
        return  $this->belongsTo(Competition::class);
    }


    /** @return \Illuminate\Database\Eloquent\Relations\HasMany<LeagueMatch, $this> */
    public function league_matches(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return  $this->hasMany(LeagueMatch::class, "league_weeks_id");
    }
}

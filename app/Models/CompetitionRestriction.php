<?php

namespace App\Models;

use App\Models\Competition\Competition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompetitionRestriction extends Model
{
    use HasFactory;

    protected $fillable = [
        'competition_id',
        'min_age',
        'max_age',
        'gender',
        'province',
        'city',
        'ranking_from',
        'ranking_to',
    ];


    public function competition()
    {
        return $this->belongsTo(Competition::class);
    }
}

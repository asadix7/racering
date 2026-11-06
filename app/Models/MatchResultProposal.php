<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MatchResultProposal extends Model
{
    public const PENDING  = 0;
    public const ACCEPTED = 1;
    public const REJECTED = 2;

    protected $fillable = [
        'matchable_id',
        'matchable_type',
        'competition_id',
        'user_id',
        'responder_id',
        'host_score',
        'guest_score',
        'winner',
        'status',
    ];

    public function matchable()
    {
        return $this->morphTo();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

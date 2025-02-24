<?php

namespace App\Models;

use App\Models\Competition\Competition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompetitionBan extends Model
{
    use HasFactory;


    protected $fillable = [
        'competition_id',
        'creator_id',
        'user_id',
        'reason',
        'permanent',
        'start_at',
        'end_at',
    ];


    public function competition()
    {
        return $this->belongsTo(Competition::class, 'competition_id', 'id');
    }
    public function users()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id', 'id');
    }
}

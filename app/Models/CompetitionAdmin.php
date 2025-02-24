<?php

namespace App\Models;

use App\Models\Competition\Competition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompetitionAdmin extends Model
{
    use HasFactory;

    protected $fillable = ['competition_id', 'user_id'];

    public function competition()
    {
        return $this->belongsTo(Competition::class, 'competition_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

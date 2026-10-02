<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MatchTimeConversation extends Model
{
    use HasFactory;


    protected $fillable = [
        'matchable_id',
        'matchable_type',
        'participant_id',
        'user_id',
        'start_at',
        'status',
        'created_at',
        'updated_at',
    ];
    protected $guarded = [];


    public function matchable()
    {
        return $this->morphTo(); // ارتباط با چندین مدل (Match و GroupMatch)
    }

    public function participant()
    {
        return $this->belongsTo(Participant::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use App\Models\Competition\Competition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Complaint extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'competition_id',
        'competitor_user_id',
        'category_id',
        'ticket_id',
        'description',
        'status',
        'matchable_id',
        'matchable_type',
    ];

    protected $casts = [
        'status' => 'int',

    ];


    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    public function competitor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'competitor_user_id');
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class, 'competition_id');
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'ticket_id');
    }
    public function matchable(): MorphTo
    {
        return $this->morphTo();
    }

    public function Complainant(){
        return $this->user() ;
    }
}

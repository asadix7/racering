<?php

namespace App\Models;

use App\Models\Competition\Competition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Medal extends Model
{
    use HasFactory;
    protected $table            = 'medals';
    public const EXCERPT_LENGTH = 150;
    public $timestamps          = true;
    protected $fillable         = [
        'id',
        'competition_id',
        'participant_id',
        'type',
        'placement',
        'has_prize',
        'created_at',
        'updated_at',
    ];

    public function participant()
    {
        return $this->belongsTo(Participant::class, 'participant_id', 'id');
    }
    public function competition()
    {
        return $this->belongsTo(Competition::class, 'competition_id', 'id');
    }
}

<?php

namespace App\Models\Competition;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Competition_logs extends Model
{
    use HasFactory;
    protected $table    = 'competition_logs';
    protected $fillable = [
        'competition_id',
        'type',
        'data',
        'additional_data',
        'created_at',
        'updated_at',
    ];


    protected $casts = [
        'additional_data' => 'array',
    ];


    public function competition()
    {
        return $this->belongsTo(Competition::class, 'competition_id', 'id');
    }
}

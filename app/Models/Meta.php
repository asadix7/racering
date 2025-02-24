<?php

namespace App\Models;

use App\Models\Competition\Elimination\Matches;
use Illuminate\Database\Eloquent\Model;

class Meta extends Model
{
    protected $table    = 'meta';
    public $timestamps  = true;
    protected $fillable = [
        'id',
        'metable_id',
        'metable_type',
        'key',
        'value',
        'created_at',
        'updated_at',
    ];

    public function metable()
    {
        return $this->morphTo();
    }

    public function user()
    {
        return $this->hasOne(User::class, 'id', 'metable_id');
    }
    public function participant()
    {
        return $this->belongsTo(Participant::class, 'value', 'id');
    }
    public function match()
    {
        return $this->belongsTo(Matches::class, 'value', 'id');
    }
    public function media()
    {
        return $this->belongsTo(Media::class, 'value', 'id');
    }
}

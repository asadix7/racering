<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Like extends Model
{
    use HasFactory;
    public $table      = 'likeables';
    public $timestamps = true;

    public const FOLLOW = "follow";
    public const FOLLOW_REQUEST = "follow_request";


    protected $fillable = [
        'id',
        'user_id',
        'action',
        'value',
        'likeable_type',
        'likeable_id',
        'created_at',
        'updated_at',
    ];

    public function likeable()
    {
        return $this->morphTo('likeable');
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

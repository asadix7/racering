<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Block extends Model
{
    use HasFactory;

    protected $fillable = [
        'id',
        'blocker_id',
        'blocked_id',
        'created_at',
        'updated_at',
    ];
    public $timestamps = true;
}

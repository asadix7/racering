<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdminNotifications extends Model
{
    use HasFactory;
    protected $table    = 'adminNotifications';
    public $timestamps  = true;
    protected $fillable = [
        'id',
        'title',
        'text',
        'created_at',
        'updated_at',
    ];
}

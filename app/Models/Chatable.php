<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chatable extends Model
{
    protected $table    = 'chatables';
    public $timestamps  = true;
    protected $fillable = [
        'chat_id',
        'chatable_type',
        'chatable_id',
    ];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use HasFactory;
    protected $table    = 'lists';
    protected $fillable = [
        'id',
        'name',
        'menu_id',
        'parent_id',
        'url',
        'user_id',
        'created_at',
        'updated_at',
    ];
}

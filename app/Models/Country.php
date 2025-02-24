<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    use HasFactory;
    protected $table    = 'countries';
    public $timestamps  = true;
    protected $fillable = [
        'id',
        'code',
        'name',
        'phonecode',
        'created_at',
        'updated_at',
    ];
    public function provinces()
    {
        return $this->hasMany(Province::class);
    }
}

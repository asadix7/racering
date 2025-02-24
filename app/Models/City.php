<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class City extends Model
{
    use HasFactory;
    protected $table    = 'cities';
    public $timestamps  = true;
    protected $fillable = [
        'id',
        'name',
        'province_id',
        'created_at',
        'updated_at',
    ];
    public function province()
    {
        return $this->belongsTo(Province::class);
    }
}

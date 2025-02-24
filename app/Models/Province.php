<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Province extends Model
{
    use HasFactory;
    protected $table    = 'provinces';
    public $timestamps  = true;
    protected $fillable = [
        'id',
        'name',
        'country_id',
        'created_at',
        'updated_at',
    ];
    public function country()
    {
        return $this->belongsTo(Country::class);
    }
    public function cities()
    {
        return $this->hasMany(City::class);
    }
}

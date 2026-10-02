<?php

namespace App\Models;

use App\Models\Competition\Competition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\City;
use App\Models\Province;

class Discount extends Model
{
    use HasFactory;
    public $table      = 'discount';
    public $timestamps = true;

    protected $fillable = [
        'name', 'value', 'start_at', 'end_at', 'quantity','min_age','max_age'
    ];

    protected $casts = [
        'value' => 'integer',
    ];

    public function setValueAttribute($value){
        $this->attributes['value'] = filter_var($value, FILTER_SANITIZE_NUMBER_INT);
    }
    public function competitions(){
        return $this->belongsToMany(Competition::class);
    }
    public function provinces(){
        return $this->belongsToMany(Province::class);
    }
    public function cities(){
        return $this->belongsToMany(City::class);
    }

}

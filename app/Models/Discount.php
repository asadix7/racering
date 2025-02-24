<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    use HasFactory;
    public $table      = 'discount';
    public $timestamps = true;

    protected $fillable = [
        'name', 'value', 'start_at', 'end_at',
    ];

    protected $casts = [
        'value' => 'integer',
    ];

    public function setValueAttribute($value){
        $this->attributes['value'] = filter_var($value, FILTER_SANITIZE_NUMBER_INT);
    }


}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class userRestriction extends Model
{
    use HasFactory;


    protected $fillable = ['user_id', 'restriction_type', 'is_active'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }


}

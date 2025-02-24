<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserProfileGame extends Model
{
    use HasFactory;

    protected $fillable = [
        'console_id',
        'user_id',
        'account_name',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function  console()
    {
        return $this->belongsTo(Console::class);
    }


}

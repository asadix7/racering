<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class User_logs extends Model
{
    use HasFactory;

    protected $table    = 'user_logs';
    protected $fillable = [
        'user_id',
        'type',
        'data',
        'created_at',
        'updated_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }


    public function get_type_name()
    {
        return config("app.userLog.{$this->type}");
    }
}

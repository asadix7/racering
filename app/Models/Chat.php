<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Chat extends Model
{
    use HasFactory;
    use UsesUuid;
    protected $table    = 'chats';
    public $timestamps  = true;
    protected $fillable = [
        'id',
        'type',
        'status',
        'creator_id',
        'receiver_id',
    ];
    public function messages()
    {
        return $this->hasMany(Message::class);
    }
    public function isArchive()
    {
        return $this->status == 0;
    }

    public function users()
    {
        return $this->morphedByMany(User::class, 'chatable');
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    use HasFactory;
    use UsesUuid;
    protected $table   = 'messages';
    public $timestamps = true;

    public const UNREAD_MESSAGE = 0;
    protected $fillable         = [
        'id',
        'chat_id',
        'from_id',
        'from_type',
        'to_id',
        'to_type',
        'contentType',
        'reply',
        'seen',
        'message',
        'created_at',
        'updated_at',
    ];
    protected $casts = [
        'message' => 'array',
    ];
    public function user()
    {
        return $this->belongsTo(User::class, 'from_id', 'id');
    }
}

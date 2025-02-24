<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TicketMessage extends Model
{
    use HasFactory;
    protected $table    = 'ticket_messages';
    public $timestamps  = true;
    protected $fillable = [
        'id',
        'ticket_id',
        'user_id',
        'content',
        'created_at',
        'updated_at',
    ];
    protected $casts = [
        'content' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->first();
    }
    public function ticket()
    {
        return $this->belongsTo(Ticket::class)->first();
    }
}

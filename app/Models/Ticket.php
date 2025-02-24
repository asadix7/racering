<?php

namespace App\Models;

use App\Enums\TicketStatus;
use App\Models\Competition\Competition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;

    public const COMPLAIN_CAT_ID = 17;
    protected $table             = 'tickets';
    public $timestamps           = true;
    protected $fillable          = [
        'id',
        'subject',
        'user_id',
        'competition_id',
        'status',
        'created_at',
        'updated_at',
    ];
    public function categories()
    {
        return $this->morphToMany(Category::class, 'categorizable');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function competition()
    {
        return $this->belongsTo(Competition::class, 'competition_id', 'id');
    }
    public function url($userWantLink = null)
    {
        $url = route('dashboard.tickets.show', $this->id);
        /** @var User $userWantLink */
        if(!is_null($userWantLink) && $userWantLink->isAdmin()){
                $url = route('admin.tickets.visit',$this->id);
            }

        return $url;
    }
    public function messages()
    {
        return $this->hasMany(TicketMessage::class);
    }

    public function getStatusName()
    {
        return TicketStatus::getStatusName($this->status);

    }

    public function complatint()
    {
        return $this->hasOne(Complaint::class, 'ticket_id', 'id');
    }
}

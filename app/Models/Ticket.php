<?php

namespace App\Models;

use App\Enums\TicketStatus;
use App\Models\Competition\Competition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;

    public const COMPLAIN_CAT_SLUG   = 'match-complaint';
    public const COMPLAIN_TOPIC_SLUG = 'match-complaint-result';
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

    // A complaint stays between the organizer and the players; the site admin only sees it once escalated
    public function isPrivateComplaint(): bool
    {
        $complaint = $this->complatint;
        return $complaint && $complaint->status < \App\Enums\ComplaintStatus::ADMIN_CHECK->value;
    }

    public function scopeVisibleToAdmin($query)
    {
        return $query->whereDoesntHave('complatint', function ($query) {
            $query->where('status', '<', \App\Enums\ComplaintStatus::ADMIN_CHECK->value);
        });
    }

    public function scopeOrderByPreferredStatus($query)
    {
        // ترتیب دلخواه شما:
        $statusOrder = [
            TicketStatus::WAITING->value,         // 1
            TicketStatus::PENDING->value,         // 3
            TicketStatus::ANSWER->value,          // 2
            TicketStatus::BASKET_COMPLETE->value, // 4
        ];

        // ساخت CASE به‌صورت داینامیک (DB-agnostic)
        $case = 'CASE';
        foreach ($statusOrder as $i => $statusValue) {
            $rank = $i + 1;
            $case .= " WHEN status = {$statusValue} THEN {$rank}";
        }
        $case .= ' ELSE ' . (count($statusOrder) + 1) . ' END';

        return $query
            ->orderByRaw($case)
            ->orderBy('created_at', 'asc'); // قدیمی به جدید داخل هر گروه
    }

}

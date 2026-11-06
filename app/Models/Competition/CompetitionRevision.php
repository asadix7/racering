<?php

namespace App\Models\Competition;

use App\Models\Enums\CompetitionApprovalStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class CompetitionRevision extends Model
{
    protected $table = 'competition_revisions';

    protected $fillable = [
        'competition_id',
        'user_id',
        'payload',
        'media',
        'status',
        'admin_note',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'payload'     => 'array',
        'media'       => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function competition()
    {
        return $this->belongsTo(Competition::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', CompetitionApprovalStatus::PENDING);
    }

    /** media ids the owner asked to remove from the live gallery */
    public function removedMediaIds(): array
    {
        return array_values(array_unique((array) data_get($this->media, 'remove', [])));
    }
}

<?php

namespace App\Models;

use App\Models\Competition\Competition;
use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Model;

class Invite extends Model
{
    use UsesUuid;
    public $table      = 'invites';
    public $timestamps = true;

    protected $fillable = [
        'id',
        'user_id',
        'competition_id',
        'invited_type',
        'invited_id',
        'status',
        'created_at',
        'updated_at',
    ];

    public function getStatusAttribute()
    {
        $status      = $this->attributes['status'];
        $competition = $this->competition()->first();
        if (is_null($competition) || !$competition->purchasable()) {
            $status = 0;
        }
        if ($status != $this->attributes['status']) {
            $this->status = $status;
            $this->save();
        }
        return (int) $status;
    }
    public function inviter()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }
    public function invited()
    {
        return $this->morphTo('invited');
    }
    public function status()
    {
        $statuses = [
            0 => 'منقضی شده',
            1 => 'در انتظار',
            2 => 'رد شده',
            3 => 'قبول شده',
        ];
        return @$statuses[$this->status];
    }
    public function competition()
    {
        return $this->hasOne(Competition::class, 'id', 'competition_id');
    }
}

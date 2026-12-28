<?php

namespace App\Models;

use App\Enums\CompetitionAdminPermission;
use App\Models\Competition\Competition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompetitionAdmin extends Model
{
    use HasFactory;

    public const STATUS_CANCELED = 0;
    public const STATUS_PENDING  = 1;
    public const STATUS_REJECTED = 2;
    public const STATUS_ACCEPTED = 3;

    protected $fillable = ['competition_id', 'user_id', 'inviter_id', 'permissions', 'status'];

    protected $casts = [
        'permissions' => 'array',
        'status'      => 'integer',
    ];

    public function competition()
    {
        return $this->belongsTo(Competition::class, 'competition_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function inviter()
    {
        return $this->belongsTo(User::class, 'inviter_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACCEPTED);
    }

    /** rows that take one of the MAX_ADMINS slots (pending + accepted) */
    public function scopeOccupying($query)
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_ACCEPTED]);
    }

    public function has(string $permission): bool
    {
        return $this->hasPermission($permission);
    }

    public function hasPermission(string $permission): bool
    {
        $permissions = $this->permissions ?? [];

        return in_array(CompetitionAdminPermission::FULL->value, $permissions, true)
            || in_array($permission, $permissions, true);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isAccepted(): bool
    {
        return $this->status === self::STATUS_ACCEPTED;
    }

    public function statusText(): string
    {
        return [
            self::STATUS_CANCELED => 'لغو شده',
            self::STATUS_PENDING  => 'در انتظار',
            self::STATUS_REJECTED => 'رد شده',
            self::STATUS_ACCEPTED => 'قبول شده',
        ][$this->status] ?? '';
    }

    public function permissionLabels(): array
    {
        return CompetitionAdminPermission::labels($this->permissions ?? []);
    }
}

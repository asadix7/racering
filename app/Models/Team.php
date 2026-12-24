<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use LogicException;

class Team extends Model
{
    use HasFactory;
    use HasUlids;

    protected $fillable = [
        'game_id',
        'owner_id',
        'name',
        'description',
        'tagline',
        'region',
        'avatar_path',
    ];

    protected $attributes = ['lifecycle_status' => 'active'];

    public function isActive(): bool
    {
        return $this->lifecycle_status === 'active';
    }

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected static function booted(): void
    {
        static::updating(function (self $team): void {
            if ($team->isDirty(['game_id', 'public_id', 'creator_id'])) {
                throw new LogicException('A team cannot change its game, creator or public identity.');
            }
        });
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id')->withTrashed();
    }

    /** Current memberships only; ownership is a separate relation. */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'team_memberships')
            ->withPivot('game_id')->withTimestamps();
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id')->withTrashed();
    }
}

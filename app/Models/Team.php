<?php

namespace App\Models;

use App\Services\Team\TeamUsernameService;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Builder;
use LogicException;

class Team extends Model
{
    use HasFactory;
    use HasUlids;

    protected $fillable = [
        'game_id',
        'owner_id',
        'name',
        'username',
        'description',
        'tagline',
        'region',
        'avatar_path',
        'cover_path',
    ];

    protected $attributes = ['lifecycle_status' => 'active'];

    /** The same public boundary for directory, profile, follow and future notifications. */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('teams.lifecycle_status', 'active')
            ->whereHas('game', fn ($game) => $game->where('teams_enabled', true)->where('publish', 1));
    }

    /** @return MorphMany<Like, $this> */
    public function likes(): MorphMany
    {
        return $this->morphMany(Like::class, 'likeable');
    }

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
        static::creating(function (self $team): void {
            if ($team->username !== null) {
                $team->username = app(TeamUsernameService::class)->validateCandidate($team->username);
            }
        });

        static::created(function (self $team): void {
            try {
                app(TeamUsernameService::class)->registerCreated($team);
            } catch (\Throwable $exception) {
                // Direct model creation is not wrapped by TeamService. Remove the
                // just-inserted row so a rejected username cannot leave an orphan.
                Team::query()->whereKey($team->getKey())->delete();
                throw $exception;
            }
        });

        static::updating(function (self $team): void {
            if ($team->isDirty(['game_id', 'public_id', 'creator_id'])) {
                throw new LogicException('A team cannot change its game, creator or public identity.');
            }
            if ($team->isDirty('username')) {
                throw new LogicException('A team username must be changed through TeamUsernameService.');
            }
        });
    }

    /** Legacy tournament image contract; team media uses the public disk. */
    public function avatar(?string $size = null): string
    {
        return $this->avatar_path
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->avatar_path)
            : asset('assets/img/default.jpg');
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->cover_path)
            : null;
    }

    /** Display only; coverUrl() retains its uploaded-media semantics for the editor. */
    public function displayCoverUrl(): ?string
    {
        return $this->coverUrl() ?: $this->game?->coverUrl();
    }

    public function displayName(bool $showVipIcon = false): string
    {
        return $this->name;
    }

    public function url(): string
    {
        return config('teams.public_enabled') && $this->isActive() && $this->public_id
            ? route('teams.public.show', $this->public_id) : '#';
    }

    public function displayNameWithlink(): string
    {
        return '<a href="'.e($this->url()).'">'.e($this->displayName()).'</a>';
    }

    /** @return BelongsTo<Game, $this> */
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

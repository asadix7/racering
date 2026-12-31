<?php

namespace App\Services\Team;

use App\Models\Game;
use App\Models\Options;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use UnexpectedValueException;

/**
 * Team-specific settings, separate from individual competition and plan limits.
 * Only this service writes these option keys. No user-facing operations yet.
 */
class TeamSettings
{
    private const DEFAULT_KEY = 'teams.settings.defaults';

    private const DEFAULTS = [
        'max_teams_created' => 6,
        'max_members' => 32,
        'renewal_grace_days' => 7,
        'annual_fee_min' => 100000,
        'annual_fee_max' => 2000000,
        'competition_refund_percentage' => 100,
    ];

    private const GAME_FIELDS = ['max_teams_created', 'max_members'];

    /** @return array<string,int> */
    public function defaults(): array
    {
        return array_replace(self::DEFAULTS, $this->decode(Options::where('key', self::DEFAULT_KEY)->value('value')));
    }

    /** Read only the configured member ceilings for games on the public page.
     * @param iterable<Game> $games
     * @return array<int,int>
     */
    public function publicMemberLimits(iterable $games): array
    {
        $scopes = [];
        foreach ($games as $game) {
            $scopes[(int) $game->getKey()] = $this->gameKey($game);
        }
        if ($scopes === []) return [];
        $values = Options::whereIn('key',[self::DEFAULT_KEY,...array_values($scopes)])->pluck('value','key');
        $defaults = array_replace(self::DEFAULTS,$this->decode($values->get(self::DEFAULT_KEY)));
        $limits = [];
        foreach ($scopes as $id=>$scope) {
            $limits[$id] = $this->decode($values->get($scope),true)['max_members'] ?? $defaults['max_members'];
        }
        return $limits;
    }

    /** @return array<string,int> */
    public function forGame(Game $game): array
    {
        return $this->resolveForGame($game);
    }

    /**
     * Serialize creation with global and per-game settings writes.
     * Call inside the operation transaction, before locking users or teams.
     * @return array{game: Game, settings: array<string,int>}
     */
    public function lockGameAndSettings(Game $game): array
    {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException('Team settings locks require a transaction.');
        }

        $this->lockDefaults();
        $game = Game::query()->lockForUpdate()->findOrFail($game->getKey());

        return ['game' => $game, 'settings' => $this->resolveForGame($game, true)];
    }

    /** @return array<string,int> */
    private function resolveForGame(Game $game, bool $lock = false): array
    {
        $key = $this->gameKey($game);
        $query = Options::whereIn('key', [self::DEFAULT_KEY, $key]);
        if ($lock) {
            $query->lockForUpdate();
        }
        $values = $query->pluck('value', 'key');

        return array_replace(
            self::DEFAULTS,
            $this->decode($values->get(self::DEFAULT_KEY)),
            $this->decode($values->get($key), true)
        );
    }

    public function overridesForGame(Game $game): array
    {
        return $this->decode(Options::where('key', $this->gameKey($game))->value('value'), true);
    }

    public function revision(?Game $game = null): int
    {
        return (int) DB::table('team_setting_revisions')
            ->where('scope', $game ? $this->gameKey($game) : self::DEFAULT_KEY)->max('id');
    }

    private function assertRevision(?Game $game, ?int $expected): void
    {
        if ($expected !== null && $expected !== $this->revision($game)) {
            throw ValidationException::withMessages(['settings' => 'تنظیمات تغییر کرده است. صفحه را دوباره باز کنید.']);
        }
    }

    /** Update only supplied global settings. */
    public function updateDefaults(User $actor, array $changes, ?int $expectedRevision = null): void
    {
        Gate::forUser($actor)->authorize('manageSettings', Team::class);
        $changes = $this->validate($changes);

        DB::transaction(function () use ($actor, $changes, $expectedRevision) {
            $option = $this->lockDefaults();
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($actor)->authorize('manageSettings', Team::class);
            $this->assertRevision(null, $expectedRevision);
            $before = array_replace(self::DEFAULTS, $this->decode($option->value));
            $after = array_replace($before, $changes);
            $this->validate($after);

            $this->persist($actor, $option, $before, $after);
        }, 3);
    }

    /**
     * Replace the game-specific overrides; an empty array restores inheritance.
     * Global settings (fees and renewal grace) cannot be overridden per game.
     */
    public function setGameOverrides(User $actor, Game $game, array $overrides, ?int $expectedRevision = null): void
    {
        Gate::forUser($actor)->authorize('manageSettings', Team::class);
        $overrides = $this->validate($overrides, true);

        DB::transaction(function () use ($actor, $game, $overrides, $expectedRevision) {
            $this->lockDefaults();
            $game = Game::query()->lockForUpdate()->findOrFail($game->getKey());
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($actor)->authorize('manageSettings', Team::class);
            $this->assertRevision($game, $expectedRevision);
            $key = $this->gameKey($game);
            $option = Options::firstOrNew(['key' => $key]);
            $before = $this->decode($option->value, true);

            $this->persist($actor, $option, $before, $overrides);
        }, 3);
    }

    private function lockDefaults(): Options
    {
        // The unique options.key plus a common row lock serializes settings writes,
        // including the first write. The transaction also covers the audit record.
        DB::table('options')->insertOrIgnore([
            'key' => self::DEFAULT_KEY,
            'value' => json_encode(self::DEFAULTS, JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Options::where('key', self::DEFAULT_KEY)->lockForUpdate()->firstOrFail();
    }

    private function gameKey(Game $game): string
    {
        if (!$game->exists) {
            throw new \InvalidArgumentException('Team settings require a persisted game.');
        }

        return 'teams.settings.game.' . $game->getKey();
    }

    private function persist(User $actor, Options $option, array $before, array $after): void
    {
        // Map order is not a settings change.
        if ($before == $after) {
            return;
        }

        $option->value = json_encode($after, JSON_THROW_ON_ERROR);
        $option->save();

        DB::table('team_setting_revisions')->insert([
            'scope' => $option->key,
            'actor_id' => $actor->getKey(),
            'old_values' => json_encode($before, JSON_THROW_ON_ERROR),
            'new_values' => json_encode($after, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }

    /** @return array<string,int> */
    private function decode(?string $value, bool $game = false): array
    {
        if ($value === null) {
            return [];
        }

        $data = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new UnexpectedValueException('Invalid stored team settings.');
        }

        return $this->validate($data, $game);
    }

    /** @return array<string,int> */
    private function validate(array $values, bool $game = false): array
    {
        $allowed = $game ? self::GAME_FIELDS : array_keys(self::DEFAULTS);
        if (array_diff(array_keys($values), $allowed)) {
            throw ValidationException::withMessages(['settings' => 'Unknown team setting.']);
        }

        $rules = [];
        foreach ($allowed as $key) {
            $rules[$key] = $key === 'competition_refund_percentage'
                ? ['sometimes', 'required', 'integer', 'between:0,100']
                : ['sometimes', 'required', 'integer', 'min:1'];
        }
        foreach ($values as $key => $value) {
            if (!is_int($value) && !is_string($value)) {
                throw ValidationException::withMessages([$key => 'An integer is required.']);
            }
        }

        $validated = array_map(fn ($value) => (int) $value, Validator::make($values, $rules)->validate());
        if (isset($validated['annual_fee_min'], $validated['annual_fee_max'])
            && $validated['annual_fee_min'] > $validated['annual_fee_max']) {
            throw ValidationException::withMessages(['annual_fee_max' => 'Maximum fee must not be less than minimum fee.']);
        }

        return $validated;
    }
}

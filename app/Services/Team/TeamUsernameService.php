<?php

namespace App\Services\Team;

use App\Models\Team;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TeamUsernameService
{
    public const MIN_LENGTH = 3;

    public const MAX_LENGTH = 30;

    private const PATTERN = '/\A[a-z0-9](?:[a-z0-9_-]{1,28}[a-z0-9])\z/D';

    private const ULID_PATTERN = '/\A[0-9A-HJKMNP-TV-Z]{26}\z/iD';

    public function normalize(?string $username): ?string
    {
        if ($username === null) {
            return null;
        }

        $username = trim($username);

        return $username === '' ? null : Str::lower($username);
    }

    /**
     * Validate the public shape and reservation rules of a candidate username.
     * Availability is checked against the atomic registry when requested.
     */
    public function validateCandidate(?string $username, ?int $teamId = null, bool $checkAvailability = true): ?string
    {
        $normalized = $this->normalize($username);
        if ($normalized === null) {
            return null;
        }

        if (preg_match(self::ULID_PATTERN, $normalized) || preg_match('/\A[0-9]+\z/D', $normalized)) {
            throw ValidationException::withMessages([
                'username' => 'نام کاربری نمی‌تواند شبیه شناسه عمومی یا فقط عدد باشد.',
            ]);
        }

        $reserved = array_map(
            static fn (mixed $name): string => Str::lower((string) $name),
            (array) config('teams.reserved_usernames', [])
        );
        if (in_array($normalized, $reserved, true)) {
            throw ValidationException::withMessages([
                'username' => 'این نام کاربری رزرو شده است؛ نام دیگری انتخاب کنید.',
            ]);
        }

        if (strlen($normalized) < self::MIN_LENGTH || strlen($normalized) > self::MAX_LENGTH
            || !preg_match(self::PATTERN, $normalized)) {
            throw ValidationException::withMessages([
                'username' => 'نام کاربری باید ۳ تا ۳۰ نویسه انگلیسی کوچک، عدد، خط تیره یا زیرخط باشد و با حرف یا عدد شروع و تمام شود.',
            ]);
        }

        if ($checkAvailability) {
            $registered = DB::table('team_usernames')->where('username', $normalized)->first(['team_id']);
            if ($registered !== null && ($teamId === null || (int) $registered->team_id !== $teamId)) {
                throw $this->taken();
            }
        }

        return $normalized;
    }

    /**
     * Register the username of a newly created team. A blank username is
     * generated here, at actual team creation, not when an offer is proposed.
     */
    public function registerCreated(Team $team): string
    {
        return DB::transaction(function () use ($team): string {
            $locked = Team::query()->whereKey($team->getKey())->lockForUpdate()->first();
            if (!$locked instanceof Team) {
                throw new \RuntimeException('Cannot register a username for a missing team.');
            }

            $current = $this->normalize($locked->username);
            if ($current !== null) {
                $candidate = $this->validateCandidate($current, (int) $locked->id, true);
                if ($candidate !== null) {
                    $this->claimForTeam((int) $locked->id, $candidate);
                    if ($candidate !== $locked->username) {
                        DB::table('teams')->where('id', $locked->id)->update(['username' => $candidate]);
                    }
                    $this->syncModel($team, $candidate);

                    return $candidate;
                }
            }

            return $this->generateAndAssign($locked, $team);
        }, 3);
    }

    /**
     * Change the current username and keep every previous name in the
     * registry. The caller owns the surrounding transaction and authorization.
     */
    public function rename(Team $team, ?string $requested): string
    {
        return DB::transaction(function () use ($team, $requested): string {
            $locked = Team::query()->whereKey($team->getKey())->lockForUpdate()->firstOrFail();
            $candidate = $this->validateCandidate($requested, (int) $locked->id, true);
            if ($candidate === null) {
                throw ValidationException::withMessages(['username' => 'نام کاربری تیم الزامی است.']);
            }

            $this->claimForTeam((int) $locked->id, $candidate);
            if ($candidate === $locked->username) {
                $this->syncModel($team, $candidate);

                return $candidate;
            }

            DB::table('teams')->where('id', $locked->id)->update(['username' => $candidate]);
            $this->syncModel($team, $candidate);

            return $candidate;
        }, 3);
    }

    /**
     * Backfill a legacy team created by the previous application version.
     */
    public function ensure(Team $team): string
    {
        return DB::transaction(function () use ($team): string {
            $locked = Team::query()->whereKey($team->getKey())->lockForUpdate()->firstOrFail();
            $current = $this->normalize($locked->username);
            if ($current !== null) {
                $candidate = $this->validateCandidate($current, (int) $locked->id, true);
                if ($candidate !== null) {
                    $this->claimForTeam((int) $locked->id, $candidate);
                    if ($candidate !== $locked->username) {
                        DB::table('teams')->where('id', $locked->id)->update(['username' => $candidate]);
                    }
                    $this->syncModel($team, $candidate);

                    return $candidate;
                }
            }

            $historical = DB::table('team_usernames')->where('team_id', $locked->id)
                ->orderByDesc('id')->value('username');
            if (is_string($historical) && $historical !== '') {
                DB::table('teams')->where('id', $locked->id)->update(['username' => $historical]);
                $this->syncModel($team, $historical);

                return $historical;
            }

            return $this->generateAndAssign($locked, $team);
        }, 3);
    }

    /** @param iterable<Team> $teams */
    public function ensureMany(iterable $teams): void
    {
        foreach ($teams as $team) {
            if ($team instanceof Team && ($team->username === null || $team->username === '')) {
                $this->ensure($team);
            }
        }
    }

    private function generateAndAssign(Team $locked, Team $model): string
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $candidate = 'team-'.Str::lower(Str::random(8));
            try {
                $this->insertRegistry((int) $locked->id, $candidate);
            } catch (QueryException $exception) {
                if ($this->isUniqueViolation($exception)) {
                    continue;
                }

                throw $exception;
            }

            DB::table('teams')->where('id', $locked->id)->update(['username' => $candidate]);
            $this->syncModel($model, $candidate);

            return $candidate;
        }

        throw new \RuntimeException('Unable to generate a unique team username.');
    }

    private function claimForTeam(int $teamId, string $username): void
    {
        $registered = DB::table('team_usernames')->where('username', $username)->first(['team_id']);
        if ($registered !== null) {
            if ((int) $registered->team_id !== $teamId) {
                throw $this->taken();
            }

            return;
        }

        try {
            $this->insertRegistry($teamId, $username);
        } catch (QueryException $exception) {
            if ($this->isUniqueViolation($exception)) {
                throw $this->taken();
            }

            throw $exception;
        }
    }

    private function insertRegistry(int $teamId, string $username): void
    {
        DB::table('team_usernames')->insert([
            'team_id' => $teamId,
            'username' => $username,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function syncModel(Team $team, string $username): void
    {
        $team->setAttribute('username', $username);
        $team->syncOriginalAttribute('username');
    }

    private function taken(): ValidationException
    {
        return ValidationException::withMessages([
            'username' => 'این نام کاربری قبلاً استفاده شده و برای تیم دیگری رزرو است.',
        ]);
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        return (string) $exception->getCode() === '23000'
            || (string) $exception->getCode() === '23505'
            || str_contains($exception->getMessage(), 'Duplicate entry')
            || str_contains($exception->getMessage(), 'UNIQUE constraint failed');
    }
}

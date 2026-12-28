<?php

namespace App\Services\Team;

use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class TeamService
{
    public function __construct(
        private TeamSettings $settings,
        private TeamMembershipConditions $conditions,
        private TeamRosterLocks $rosterLocks,
        private TeamUsernameService $usernames,
    )
    {
    }

    /** Internal self-enrollment creation path. */
    public function create(User $actor, Game $game, array $attributes): Team
    {
        if (!$actor->exists) {
            throw new AuthorizationException();
        }
        if (!$game->exists) {
            throw ValidationException::withMessages(['game' => 'بازی انتخاب‌شده معتبر نیست.']);
        }

        $data = $this->validate($attributes, true);

        return $this->createWithMember($actor, $actor, $game, $data);
    }

    private function createWithMember(User $actor, User $member, Game $game, array $data): Team
    {
        return DB::transaction(function () use ($actor, $member, $game, $data): Team {
            // Lock order matches settings writes: defaults, game, user, team.
            $context = $this->settings->lockGameAndSettings($game);
            $game = $context['game'];
            $limits = $context['settings'];
            $users = User::query()->whereIn('id', [$actor->id, $member->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $actor = $users->get($actor->id);
            $member = $users->get($member->id);
            if (!$actor || !$member || $member->inactive || $member->isFullyBlocked()) {
                throw new AuthorizationException();
            }

            Gate::forUser($actor)->authorize('create', Team::class);
            if (!$game->teams_enabled || !$game->publish) {
                throw ValidationException::withMessages(['game' => 'امکان ایجاد تیم برای این بازی فعال نیست.']);
            }

            // Check the quota-th original creation using a locking current read.
            // Unlike an aggregate or snapshot read, this also sees committed
            // creations when called inside an existing transaction.
            $quotaReached = Team::query()->where('creator_id', $actor->getKey())
                ->where('game_id', $game->getKey())
                ->orderBy('id')
                ->offset($limits['max_teams_created'] - 1)
                ->lockForUpdate()
                ->first(['id']) !== null;

            if ($quotaReached) {
                throw ValidationException::withMessages(['game' => 'به سقف مجاز ایجاد تیم در این بازی رسیده‌اید.']);
            }

            if (DB::table('team_memberships')->where('user_id', $member->getKey())
                ->where('game_id', $game->getKey())->lockForUpdate()->first(['id'])) {
                throw ValidationException::withMessages(['membership' => 'نخستین عضو انتخاب‌شده در این بازی عضو تیم دیگری است.']);
            }

            $this->rosterLocks->assertMayCreateMembership($member, (int) $game->id);
            $this->conditions->assertEligible($member, $game);

            if ($limits['max_members'] < 1) {
                throw ValidationException::withMessages(['membership' => 'ظرفیت مجاز تیم برای این بازی فراهم نیست.']);
            }

            $team = new Team($data);
            $team->forceFill([
                'creator_id' => $actor->getKey(),
                'owner_id' => $actor->getKey(),
                'game_id' => $game->getKey(),
            ]);
            $team->save();

            // The unique user/game key and composite team/game FK enforce the
            // invariant even if two independent requests reach the database.
            $team->members()->attach($member->getKey(), ['game_id' => $game->getKey()]);
            DB::table('team_membership_events')->insert([
                'team_id' => $team->getKey(), 'user_id' => $member->getKey(),
                'actor_id' => $member->getKey(), 'event' => 'joined', 'created_at' => now(),
            ]);

            app(TeamRealtime::class)->teamChanged($team);

            return $team;
        }, 3);
    }

    /** Pro creator proposes an immutable team payload to a consenting first member. */
    public function offerCreation(User $owner, User $member, Game $game, array $attributes): int
    {
        if (!$owner->exists || !$member->exists || !$game->exists || $owner->id === $member->id) {
            throw new AuthorizationException();
        }
        if (array_key_exists('avatar_path', $attributes) || array_key_exists('cover_path', $attributes)) {
            throw ValidationException::withMessages(['team' => 'تصاویر را پس از پذیرش پیشنهاد ایجاد تیم بارگذاری کنید.']);
        }
        $data = $this->validate($attributes, true);
        if (($data['username'] ?? null) !== null) {
            // Fail early for an already reserved name; acceptance rechecks atomically.
            $this->usernames->validateCandidate($data['username'], null, true);
        }

        return DB::transaction(function () use ($owner, $member, $game, $data): int {
            $context = $this->settings->lockGameAndSettings($game);
            $game = $context['game'];
            $users = User::query()->whereIn('id', [$owner->id, $member->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $owner = $users->get($owner->id);
            $member = $users->get($member->id);
            if (!$owner || !$member || $member->inactive || $member->isFullyBlocked()) {
                throw new AuthorizationException();
            }
            Gate::forUser($owner)->authorize('create', Team::class);
            if (!$game->teams_enabled || !$game->publish) {
                throw ValidationException::withMessages(['game' => 'امکان ایجاد تیم برای این بازی فعال نیست.']);
            }
            if (DB::table('team_memberships')->where('user_id', $member->id)->where('game_id', $game->id)->lockForUpdate()->first(['id'])) {
                throw ValidationException::withMessages(['membership' => 'نخستین عضو انتخاب‌شده در این بازی عضو تیم دیگری است.']);
            }
            $this->rosterLocks->assertMayCreateMembership($member, (int) $game->id);
            $this->conditions->assertEligible($member, $game);
            $pending = DB::table('team_creation_offers')->where('owner_id', $owner->id)
                ->where('member_id', $member->id)->where('game_id', $game->id)->where('status', 'pending');
            (clone $pending)->where('expires_at', '<=', now())->update(['status' => 'expired', 'updated_at' => now()]);
            if ($pending->lockForUpdate()->first(['id'])) {
                throw ValidationException::withMessages(['offer' => 'برای این عضو و بازی، پیشنهاد ایجاد تیم در انتظار پاسخ وجود دارد.']);
            }

            $id = DB::table('team_creation_offers')->insertGetId([
                'owner_id' => $owner->id, 'member_id' => $member->id, 'game_id' => $game->id,
                'attributes' => json_encode($data, JSON_THROW_ON_ERROR), 'status' => 'pending',
                'expires_at' => now()->addDays(7), 'created_at' => now(), 'updated_at' => now(),
            ]);
            app(TeamRealtime::class)->usersChanged([(int) $owner->id, (int) $member->id]);

            return $id;
        }, 3);
    }

    /** Only the invited member can accept or reject. No team exists until acceptance. */
    public function resolveCreation(User $member, int $offerId, bool $accept): ?Team
    {
        if (!$member->exists) {
            throw new AuthorizationException();
        }

        return DB::transaction(function () use ($member, $offerId, $accept): ?Team {
            $preview = DB::table('team_creation_offers')->where('id', $offerId)->first();
            if (!$preview || (int) $preview->member_id !== (int) $member->id) {
                throw new AuthorizationException();
            }
            $game = Game::query()->findOrFail($preview->game_id);
            $this->settings->lockGameAndSettings($game);
            $users = User::query()->whereIn('id', [$preview->owner_id, $member->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $owner = $users->get($preview->owner_id);
            $member = $users->get($member->id);
            if (!$member || $member->inactive || $member->isFullyBlocked()) {
                throw new AuthorizationException();
            }
            $offer = DB::table('team_creation_offers')->where('id', $offerId)->lockForUpdate()->first();
            if (!$offer || $offer->status !== 'pending' || \Illuminate\Support\Carbon::parse($offer->expires_at)->lte(now())) {
                throw ValidationException::withMessages(['offer' => 'این پیشنهاد دیگر در انتظار پاسخ نیست.']);
            }
            if (!$accept) {
                DB::table('team_creation_offers')->where('id', $offerId)->update(['status' => 'rejected', 'updated_at' => now()]);

                app(TeamRealtime::class)->usersChanged([(int) $preview->owner_id, (int) $member->id]);

                return null;
            }
            if (!$owner) {
                throw new AuthorizationException();
            }
            $team = $this->createWithMember($owner, $member, $game, $this->validate(\Illuminate\Support\Arr::except(json_decode($offer->attributes, true, 512, JSON_THROW_ON_ERROR), ['avatar_path', 'cover_path']), true));
            DB::table('team_creation_offers')->where('id', $offerId)->update([
                'status' => 'accepted', 'team_id' => $team->id, 'updated_at' => now(),
            ]);

            return $team;
        }, 3);
    }

    /** Basic owner-only management remains available after Pro expiry. */
    public function update(User $actor, Team $team, array $attributes): Team
    {
        if (!$actor->exists) {
            throw new AuthorizationException();
        }

        return DB::transaction(function () use ($actor, $team, $attributes): Team {
            $actor = User::query()->lockForUpdate()->findOrFail($actor->getKey());
            $team = Team::query()->lockForUpdate()->findOrFail($team->getKey());
            Gate::forUser($actor)->authorize('update', $team);

            $data = $this->validate($attributes, false);
            $usernameProvided = array_key_exists('username', $data);
            $username = $data['username'] ?? null;
            unset($data['username']);

            $changed = false;
            $team->fill($data);
            if ($team->isDirty()) {
                $team->save();
                $changed = true;
            }
            if ($usernameProvided) {
                $this->usernames->rename($team, $username);
                $changed = true;
            }
            if ($changed) {
                app(TeamRealtime::class)->teamChanged($team);
                app(TeamRealtime::class)->publicChanged($team);
            }

            return $team;
        }, 3);
    }

    private function validate(array $attributes, bool $creating): array
    {
        if (array_diff(array_keys($attributes), ['name', 'username', 'description', 'tagline', 'region', 'avatar_path', 'cover_path'])) {
            throw ValidationException::withMessages(['team' => 'یکی از اطلاعات ارسالی تیم معتبر نیست.']);
        }

        foreach (['name', 'description', 'tagline', 'region'] as $field) {
            if (isset($attributes[$field]) && is_string($attributes[$field])) {
                $attributes[$field] = trim($attributes[$field]);
            }
        }
        foreach (['description', 'tagline', 'region'] as $field) {
            if (($attributes[$field] ?? null) === '') {
                $attributes[$field] = null;
            }
        }
        if (array_key_exists('username', $attributes) && (is_string($attributes['username']) || $attributes['username'] === null)) {
            $attributes['username'] = $this->usernames->normalize($attributes['username']);
        }

        $validated = Validator::make($attributes, [
            'name' => [$creating ? 'required' : 'sometimes', 'required', 'string', 'max:255'],
            'username' => $creating
                ? ['nullable', 'string', 'max:'.TeamUsernameService::MAX_LENGTH]
                : ['sometimes', 'required', 'string', 'max:'.TeamUsernameService::MAX_LENGTH],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'tagline' => ['sometimes', 'nullable', 'string', 'max:255'],
            'region' => ['sometimes', 'nullable', 'string', 'max:120'],
            'avatar_path' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:/\\Ateams\\/avatars\\/[A-Za-z0-9._-]+\\z/'],
            'cover_path' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:/\\Ateams\\/covers\\/[A-Za-z0-9._-]+\\z/'],
        ])->validate();

        if (array_key_exists('username', $validated) && $validated['username'] !== null) {
            $this->usernames->validateCandidate($validated['username'], null, false);
        }

        return $validated;
    }
}

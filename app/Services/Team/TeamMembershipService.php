<?php

namespace App\Services\Team;

use App\Enums\TeamCaptainPermission;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Morilog\Jalali\Jalalian;

class TeamMembershipService
{
    public function __construct(private TeamSettings $settings)
    {
    }

    public function configure(User $actor, Team $team, string $mode, array $conditions = []): void
    {
        $data = Validator::make(['mode' => $mode, 'conditions' => $conditions], [
            'mode' => ['required', 'in:open,approval,invite'],
            'conditions' => ['present', 'array:min_age,max_age,min_rank,max_rank,country_id,province_id'],
            'conditions.min_age' => ['sometimes', 'integer', 'between:0,120'],
            'conditions.max_age' => ['sometimes', 'integer', 'between:0,120'],
            'conditions.min_rank' => ['sometimes', 'integer', 'min:0'],
            'conditions.max_rank' => ['sometimes', 'integer', 'min:0'],
            'conditions.country_id' => ['sometimes', 'integer', 'exists:countries,id'],
            'conditions.province_id' => ['sometimes', 'integer', 'exists:provinces,id'],
        ])->validate();
        foreach (['age', 'rank'] as $field) {
            if (isset($conditions['min_'.$field], $conditions['max_'.$field])
                && $conditions['min_'.$field] > $conditions['max_'.$field]) {
                $this->fail('Invalid membership range.');
            }
        }
        $this->locked($actor, $actor, $team, function (User $actor, User $member, Team $team, int $capacity) use ($data): void {
            Gate::forUser($actor)->authorize('update', $team);
            $team->forceFill([
                'membership_mode' => $data['mode'],
                'membership_conditions' => $data['conditions'] === [] ? null : json_encode($data['conditions'], JSON_THROW_ON_ERROR),
            ])->save();
        });
    }

    public function join(User $member, Team $team): void
    {
        $this->locked($member, $member, $team, function (User $actor, User $member, Team $team, int $capacity): void {
            if ($team->membership_mode !== 'open') {
                $this->fail('Open membership is unavailable.');
            }
            $this->admit($actor, $member, $team, $capacity);
        });
    }

    public function request(User $member, Team $team): int
    {
        return $this->offer($member, $member, $team, 'request');
    }

    public function invite(User $actor, User $member, Team $team): int
    {
        return $this->offer($actor, $member, $team, 'invite');
    }

    private function offer(User $actor, User $member, Team $team, string $kind): int
    {
        return $this->locked($actor, $member, $team, function (User $actor, User $member, Team $team, int $capacity) use ($kind): int {
            if ($kind === 'invite') {
                $this->authorizeManager($actor, $team);
            } elseif ($team->membership_mode !== 'approval') {
                $this->fail('Membership requests are unavailable.');
            }
            $this->eligible($member, $team, $capacity);
            $query = DB::table('team_membership_requests')->where('team_id', $team->id)
                ->where('user_id', $member->id)->where('status', 'pending');
            foreach ((clone $query)->where('expires_at', '<=', now())->lockForUpdate()->get(['id']) as $expired) {
                DB::table('team_membership_requests')->where('id', $expired->id)->update(['status' => 'expired', 'updated_at' => now()]);
                $this->record($actor, $member, $team, 'expired');
            }
            if ($query->lockForUpdate()->first(['id'])) {
                $this->fail('A pending membership request or invitation already exists.');
            }
            $id = DB::table('team_membership_requests')->insertGetId([
                'team_id' => $team->id, 'user_id' => $member->id, 'actor_id' => $actor->id,
                'kind' => $kind, 'status' => 'pending', 'expires_at' => now()->addDays(7),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->record($actor, $member, $team, $kind);

            return $id;
        });
    }

    public function resolve(User $actor, int $requestId, bool $accept): void
    {
        $request = DB::table('team_membership_requests')->where('id', $requestId)->first();
        if (!$request) {
            $this->fail('Membership request not found.');
        }
        $team = Team::query()->findOrFail($request->team_id);
        $member = User::query()->findOrFail($request->user_id);
        $this->locked($actor, $member, $team, function (User $actor, User $member, Team $team, int $capacity) use ($requestId, $accept): void {
            $request = DB::table('team_membership_requests')->where('id', $requestId)->lockForUpdate()->first();
            if (!$request || (int) $request->team_id !== (int) $team->id || (int) $request->user_id !== (int) $member->id) {
                $this->fail('Membership request not found.');
            }
            if ($request->kind === 'invite') {
                if ((int) $actor->id !== (int) $member->id) {
                    throw new AuthorizationException();
                }
            } else {
                $this->authorizeManager($actor, $team);
            }
            if ($request->status !== 'pending' || CarbonImmutable::parse($request->expires_at)->lte(now())) {
                $this->fail('Membership request is no longer pending.');
            }
            if ($accept) {
                $this->admit($actor, $member, $team, $capacity);
            }
            $status = $accept ? 'accepted' : 'rejected';
            DB::table('team_membership_requests')->where('id', $requestId)->update(['status' => $status, 'updated_at' => now()]);
            $this->record($actor, $member, $team, $status);
        });
    }

    private function locked(User $actor, User $member, Team $team, callable $operation): mixed
    {
        if (!$actor->exists || !$member->exists || !$team->exists) {
            throw new AuthorizationException();
        }
        return DB::transaction(function () use ($actor, $member, $team, $operation) {
            $context = $this->settings->lockGameAndSettings($team->game()->firstOrFail());
            $game = $context['game'];
            $users = User::query()->whereIn('id', [$actor->id, $member->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $actor = $users->get($actor->id);
            $member = $users->get($member->id);
            if (!$actor || !$member || $actor->inactive || $actor->isFullyBlocked()) {
                throw new AuthorizationException();
            }
            $team = Team::query()->lockForUpdate()->findOrFail($team->id);
            if (!$game->teams_enabled || !$game->publish || (int) $team->game_id !== (int) $game->id) {
                $this->fail('Team membership is unavailable.');
            }

            return $operation($actor, $member, $team, $context['settings']['max_members']);
        }, 3);
    }

    private function authorizeManager(User $actor, Team $team): void
    {
        Gate::forUser($actor)->authorize('hasCaptainCapability', [$team, TeamCaptainPermission::ManageMembership]);
    }

    private function admit(User $actor, User $member, Team $team, int $capacity): void
    {
        $this->eligible($member, $team, $capacity);
        $team->members()->attach($member->id, ['game_id' => $team->game_id]);
        $this->record($actor, $member, $team, 'joined');
    }

    private function eligible(User $member, Team $team, int $capacity): void
    {
        if ($member->inactive || $member->isFullyBlocked()) {
            $this->fail('Member is not eligible.');
        }
        if (DB::table('team_memberships')->where('user_id', $member->id)->where('game_id', $team->game_id)
            ->lockForUpdate()->first(['id'])) {
            $this->fail('An active membership already exists in this game.');
        }
        if (DB::table('team_memberships')->where('team_id', $team->id)->orderBy('id')
            ->offset($capacity - 1)->lockForUpdate()->first(['id'])) {
            $this->fail('Team capacity reached.');
        }
        $conditions = json_decode($team->membership_conditions ?? '{}', true, 512, JSON_THROW_ON_ERROR);
        foreach (['country_id', 'province_id'] as $field) {
            if (isset($conditions[$field]) && (int) $member->{$field} !== (int) $conditions[$field]) {
                $this->fail('Membership location condition not met.');
            }
        }
        if (isset($conditions['min_age']) || isset($conditions['max_age'])) {
            $raw = (string) $member->getRawOriginal('birthday');
            try {
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
                    $this->fail('A valid birthday is required.');
                }
                $year = (int) substr($raw, 0, 4);
                $date = $year < 1700
                    ? CarbonImmutable::instance(Jalalian::fromFormat('Y-m-d', $raw)->toCarbon())
                    : CarbonImmutable::createFromFormat('!Y-m-d', $raw);
                if (!$date || $date->isFuture() || $date->age < ($conditions['min_age'] ?? 0)
                    || $date->age > ($conditions['max_age'] ?? 120)) {
                    $this->fail('Membership age condition not met.');
                }
            } catch (\Exception $exception) {
                $this->fail('Membership age condition not met.');
            }
        }
        if (isset($conditions['min_rank']) || isset($conditions['max_rank'])) {
            $rank = $member->meta()->where('key', 'Game_Rank_'.$team->game_id)->latest('id')->lockForUpdate()->first()?->value;
            if (!is_numeric($rank) || (int) $rank < ($conditions['min_rank'] ?? 0)
                || (int) $rank > ($conditions['max_rank'] ?? PHP_INT_MAX)) {
                $this->fail('Membership rank condition not met.');
            }
        }
    }

    private function record(User $actor, User $member, Team $team, string $event): void
    {
        DB::table('team_membership_events')->insert([
            'team_id' => $team->id, 'user_id' => $member->id, 'actor_id' => $actor->id,
            'event' => $event, 'created_at' => now(),
        ]);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['membership' => $message]);
    }
}

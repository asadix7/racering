<?php

namespace App\Services\Team;

use App\Models\Team;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TeamOwnershipTransfer
{
    public function __construct(private TeamSettings $settings, private TeamOwnershipSms $sms)
    {
    }

    public function issue(User $owner, User $recipient, Team $team): int
    {
        $ownerCode = (string) random_int(100000, 999999);
        do {
            $recipientCode = (string) random_int(100000, 999999);
        } while ($recipientCode === $ownerCode);
        $codes = ['owner' => $ownerCode, 'recipient' => $recipientCode];
        [$id, $phones] = $this->locked($owner, $recipient, $team, function (User $owner, User $recipient, Team $team) use ($codes): array {
            Gate::forUser($owner)->authorize('transferOwnership', $team);
            $membership = $this->eligible($owner, $recipient, $team);
            $recent = DB::table('team_ownership_transfers')->where('owner_id', $owner->id);
            if ((clone $recent)->where('created_at', '>=', now()->subMinute())->lockForUpdate()->first(['id'])
                || (clone $recent)->where('created_at', '>=', now()->subMinutes(15))->orderBy('id')->offset(2)->lockForUpdate()->first(['id'])
                || DB::table('team_ownership_transfers')->where('recipient_id', $recipient->id)
                    ->where('created_at', '>=', now()->subMinutes(15))->orderBy('id')->offset(2)->lockForUpdate()->first(['id'])) {
                $this->fail('تعداد درخواست‌های انتقال مالکیت بیش از حد مجاز است.');
            }
            $previous = DB::table('team_ownership_transfers')->where('team_id', $team->id)
                ->whereIn('status', ['sending', 'pending'])->lockForUpdate()->get(['owner_id', 'recipient_id']);
            foreach ($previous as $challenge) {
                app(TeamRealtime::class)->usersChanged([(int) $challenge->owner_id, (int) $challenge->recipient_id]);
            }
            DB::table('team_ownership_transfers')->where('team_id', $team->id)->whereIn('status', ['sending', 'pending'])
                ->update(['status' => 'superseded', 'owner_code_digest' => null, 'recipient_code_digest' => null, 'updated_at' => now()]);
            $phones = ['owner' => (string) $owner->phone, 'recipient' => (string) $recipient->phone];
            $id = DB::table('team_ownership_transfers')->insertGetId([
                'team_id' => $team->id, 'owner_id' => $owner->id, 'recipient_id' => $recipient->id,
                'recipient_membership_id' => $membership->id, 'owner_phone_digest' => $this->digest('phone:'.$phones['owner']),
                'recipient_phone_digest' => $this->digest('phone:'.$phones['recipient']),
                'expires_at' => now()->addMinutes(5), 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('team_ownership_transfers')->where('id', $id)->update([
                'owner_code_digest' => $this->digest($id.':owner:'.$codes['owner']),
                'recipient_code_digest' => $this->digest($id.':recipient:'.$codes['recipient']),
            ]);

            return [$id, $phones];
        });
        try {
            foreach ($codes as $side => $code) {
                $this->sms->send($phones[$side], $code, $side);
            }
        } catch (\Throwable $exception) {
            DB::table('team_ownership_transfers')->where('id', $id)->where('status', 'sending')->update([
                'status' => 'send_failed', 'owner_code_digest' => null, 'recipient_code_digest' => null, 'updated_at' => now(),
            ]);
            app(TeamRealtime::class)->usersChanged([(int) $owner->id, (int) $recipient->id]);
            $this->fail('ارسال کدهای انتقال مالکیت انجام نشد.');
        }
        if (DB::table('team_ownership_transfers')->where('id', $id)->where('status', 'sending')
            ->where('expires_at', '>', now())->update(['status' => 'pending', 'updated_at' => now()]) !== 1) {
            $this->fail('درخواست انتقال مالکیت دیگر در دسترس نیست.');
        }

        app(TeamRealtime::class)->usersChanged([(int) $owner->id, (int) $recipient->id]);

        return $id;
    }

    public function confirm(User $actor, int $id, string $code): void
    {
        $this->resolve($actor, $id, $code);
    }

    public function reject(User $actor, int $id): void
    {
        $this->resolve($actor, $id, null);
    }

    private function resolve(User $actor, int $id, ?string $code): void
    {
        $preview = DB::table('team_ownership_transfers')->find($id);
        if (!$preview instanceof \stdClass || !$actor->exists || !in_array((int) $actor->id, [(int) $preview->owner_id, (int) $preview->recipient_id], true)) {
            throw new AuthorizationException();
        }
        $owner = User::withTrashed()->findOrFail($preview->owner_id);
        $recipient = User::withTrashed()->findOrFail($preview->recipient_id);
        $team = Team::findOrFail($preview->team_id);
        $error = $this->locked($owner, $recipient, $team, function (User $owner, User $recipient, Team $team) use ($actor, $id, $code): ?string {
            $row = DB::table('team_ownership_transfers')->where('id', $id)->lockForUpdate()->first();
            if (!$row || $row->status !== 'pending') {
                return 'درخواست انتقال مالکیت دیگر در انتظار تأیید نیست.';
            }
            // Challenge state is private to the two participants.
            if (CarbonImmutable::parse($row->expires_at)->lte(now())) {
                app(TeamRealtime::class)->usersChanged([(int) $owner->id, (int) $recipient->id]);
                $this->finish($id, 'expired');

                return 'مهلت درخواست انتقال مالکیت پایان یافته است.';
            }
            $side = (int) $actor->id === (int) $owner->id ? 'owner' : 'recipient';
            $acting = $side === 'owner' ? $owner : $recipient;
            if ($acting->trashed() || $acting->inactive || $acting->isFullyBlocked()) {
                throw new AuthorizationException();
            }
            app(TeamRealtime::class)->usersChanged([(int) $owner->id, (int) $recipient->id]);
            if ($code === null) {
                $this->finish($id, 'rejected');

                return null;
            }
            try {
                $membership = $this->eligible($owner, $recipient, $team);
            } catch (ValidationException $exception) {
                $this->finish($id, 'superseded');

                return 'طرفین انتقال مالکیت دیگر واجد شرایط نیستند.';
            }
            if ((int) $row->recipient_membership_id !== (int) $membership->id
                || !hash_equals($row->owner_phone_digest, $this->digest('phone:'.$owner->phone))
                || !hash_equals($row->recipient_phone_digest, $this->digest('phone:'.$recipient->phone))) {
                $this->finish($id, 'superseded');

                return 'طرفین درخواست انتقال مالکیت تغییر کرده‌اند.';
            }
            $confirmed = $side.'_confirmed_at';
            $digest = $side.'_code_digest';
            $attempts = $side.'_attempts';
            if ($row->{$confirmed} !== null) {
                return 'این تأیید قبلاً ثبت شده است.';
            }
            if (!preg_match('/^\d{6}$/D', $code) || !$row->{$digest} || !hash_equals($row->{$digest}, $this->digest($id.':'.$side.':'.$code))) {
                DB::table('team_ownership_transfers')->where('id', $id)->update([$attempts => (int) $row->{$attempts} + 1, 'updated_at' => now()]);
                if ((int) $row->{$attempts} + 1 >= 5) {
                    $this->finish($id, 'locked');
                }

                return 'کد انتقال مالکیت معتبر نیست.';
            }
            DB::table('team_ownership_transfers')->where('id', $id)->update([$confirmed => now(), $digest => null, 'updated_at' => now()]);
            $other = $side === 'owner' ? 'recipient_confirmed_at' : 'owner_confirmed_at';
            if ($row->{$other} === null) {
                return null;
            }
            $this->promote($owner, $recipient, $team, $membership, $id);
            $this->finish($id, 'completed');
            app(TeamRealtime::class)->teamChanged($team, [(int) $owner->id]);
            app(TeamRealtime::class)->publicChanged($team);

            return null;
        });
        if ($error !== null) {
            $this->fail($error);
        }
    }

    private function locked(User $owner, User $recipient, Team $team, callable $operation): mixed
    {
        if (!$owner->exists || !$recipient->exists || !$team->exists || (int) $owner->id === (int) $recipient->id) {
            throw new AuthorizationException();
        }

        return DB::transaction(function () use ($owner, $recipient, $team, $operation) {
            $this->settings->lockGameAndSettings($team->game()->firstOrFail());
            $users = User::withTrashed()->whereIn('id', [$owner->id, $recipient->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $owner = $users->get($owner->id);
            $recipient = $users->get($recipient->id);
            $team = Team::query()->lockForUpdate()->findOrFail($team->id);
            if (!$owner || !$recipient) {
                throw new AuthorizationException();
            }

            return $operation($owner, $recipient, $team);
        }, 3);
    }

    private function eligible(User $owner, User $recipient, Team $team): object
    {
        if (!$team->isActive() || (int) $team->owner_id !== (int) $owner->id || $owner->trashed() || $recipient->trashed()
            || $owner->inactive || $recipient->inactive || $owner->isFullyBlocked() || $recipient->isFullyBlocked()
            || !$owner->hasVerifiedPhone() || !$recipient->hasVerifiedPhone() || (string) $owner->phone === (string) $recipient->phone) {
            $this->fail('طرفین واجد شرایط با شماره تلفن‌های تأییدشده متفاوت لازم‌اند.');
        }
        $membership = DB::table('team_memberships')->where('team_id', $team->id)->where('user_id', $recipient->id)->lockForUpdate()->first();
        if (!$membership || !app(\App\Services\Team\Finance\TeamMembershipValidity::class)->permits($team, (int) $recipient->id)) {
            $this->fail('مالک جدید باید عضو فعلی تیم باشد.');
        }

        return $membership;
    }

    private function promote(User $owner, User $recipient, Team $team, object $membership, int $id): void
    {
        if ($membership->captain_priority !== null) {
            $before = DB::table('team_memberships')->where('team_id', $team->id)->whereNotNull('captain_priority')
                ->orderBy('captain_priority')->lockForUpdate()->get()->map(fn ($row) => [
                    'user_id' => (int) $row->user_id, 'priority' => (int) $row->captain_priority,
                    'permissions' => json_decode($row->captain_permissions ?? '[]', true, 512, JSON_THROW_ON_ERROR),
                ])->all();
            $after = array_values(array_filter($before, fn ($row) => $row['user_id'] !== (int) $recipient->id));
            DB::table('team_memberships')->where('id', $membership->id)->update([
                'captain_priority' => null, 'captain_permissions' => null, 'updated_at' => now(),
            ]);
            DB::table('team_captain_revisions')->insert([
                'team_id' => $team->id, 'actor_id' => $owner->id, 'old_values' => json_encode($before, JSON_THROW_ON_ERROR),
                'new_values' => json_encode($after, JSON_THROW_ON_ERROR), 'created_at' => now(),
            ]);
        }
        $team->forceFill(['owner_id' => $recipient->id])->save();
        DB::table('team_membership_events')->insert([
            'team_id' => $team->id, 'user_id' => $recipient->id, 'actor_id' => $owner->id, 'event' => 'ownership_transferred',
            'details' => json_encode(['transfer_id' => $id, 'previous_owner_id' => $owner->id], JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
        // Existing membership of the old owner is unchanged. Never attach a non-member implicitly.
    }

    private function finish(int $id, string $status): void
    {
        DB::table('team_ownership_transfers')->where('id', $id)->update([
            'status' => $status, 'owner_code_digest' => null, 'recipient_code_digest' => null, 'updated_at' => now(),
        ]);
    }

    private function digest(string $value): string
    {
        $key = config('app.key');
        if (!is_string($key) || $key === '') {
            throw new \RuntimeException('Application key is required.');
        }

        return hash_hmac('sha256', 'team-ownership:'.$value, $key);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['ownership' => $message]);
    }
}

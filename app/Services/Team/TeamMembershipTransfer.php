<?php

namespace App\Services\Team;

use App\Models\Team;
use App\Models\User;
use App\Services\Team\Finance\TeamMembershipPeriod;
use App\Services\Team\Finance\TeamMembershipTariff;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeamMembershipTransfer
{
    private const MAX_ATTEMPTS = 5;

    public function __construct(
        private TeamSettings $settings,
        private TeamMembershipConditions $conditions,
        private TeamRosterLocks $rosterLocks,
        private TeamMembershipDeparture $departure,
        private TeamTransferSms $sms,
    ) {
    }

    /** Issue a challenge for an open or explicitly consenting destination. The caller displays the transfer warning first. */
    public function issue(User $member, Team $source, Team $target, ?int $requestId = null): int
    {
        return $this->issueChallenge($member, $source, $target, $requestId, null);
    }

    /** Test-only: bind the displayed paid quote to this exact SMS challenge. */
    public function issuePaid(User $member, Team $source, Team $target, mixed $revision, mixed $amount, ?int $requestId = null): int
    {
        return $this->issueChallenge($member, $source, $target, $requestId, $this->paidQuote($revision, $amount));
    }

    /** @param array{revision_id: int, amount: int}|null $quote */
    private function issueChallenge(User $member, Team $source, Team $target, ?int $requestId, ?array $quote): int
    {
        $code = (string) random_int(100000, 999999);
        [$id, $phone] = $this->locked($member, $source, $target, function (User $member, Team $source, Team $target, int $capacity) use ($code, $requestId, $quote): array {
            $membership = $this->validateDestination($member, $source, $target, $capacity, $requestId, $quote);
            if (DB::table('team_membership_transfers')->where('user_id', $member->id)
                ->where('created_at', '>=', now()->subMinute())->lockForUpdate()->first(['id'])
                || DB::table('team_membership_transfers')->where('user_id', $member->id)
                    ->where('created_at', '>=', now()->subMinutes(15))->orderBy('id')->offset(2)->lockForUpdate()->first(['id'])) {
                $this->fail('Too many transfer code requests.');
            }
            DB::table('team_membership_transfers')->where('user_id', $member->id)
                ->whereIn('status', ['sending', 'pending'])->update(['status' => 'superseded', 'code_digest' => null, 'updated_at' => now()]);
            $id = DB::table('team_membership_transfers')->insertGetId([
                'user_id' => $member->id, 'source_team_id' => $source->id, 'target_team_id' => $target->id,
                'source_membership_id' => $membership->id, 'request_id' => $requestId, 'phone_digest' => $this->digest((string) $member->phone),
                'expires_at' => now()->addMinutes(5), 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('team_membership_transfers')->where('id', $id)->update(['code_digest' => $this->challengeDigest((int) $id, $code, $quote)]);

            return [$id, (string) $member->phone];
        });

        try {
            $this->sms->send($phone, $code);
        } catch (\Throwable $exception) {
            DB::table('team_membership_transfers')->where('id', $id)->where('status', 'sending')
                ->update(['status' => 'send_failed', 'code_digest' => null, 'updated_at' => now()]);
            app(TeamRealtime::class)->usersChanged([(int) $member->id]);
            // Do not expose provider errors containing phone numbers or codes.
            $this->fail('Transfer code could not be sent.');
        }
        if (DB::table('team_membership_transfers')->where('id', $id)->where('status', 'sending')
            ->where('expires_at', '>', now())->update(['status' => 'pending', 'updated_at' => now()]) !== 1) {
            $this->fail('Transfer challenge is no longer available.');
        }

        app(TeamRealtime::class)->usersChanged([(int) $member->id]);

        return $id;
    }

    public function confirm(User $member, int $transferId, string $code): void
    {
        $this->confirmChallenge($member, $transferId, $code, null);
    }

    /** Test-only: the same member explicitly confirms the exact bound quote and OTP. */
    public function confirmPaid(User $member, int $transferId, string $code, mixed $revision, mixed $amount): void
    {
        $this->confirmChallenge($member, $transferId, $code, $this->paidQuote($revision, $amount));
    }

    /** @param array{revision_id: int, amount: int}|null $quote */
    private function confirmChallenge(User $member, int $transferId, string $code, ?array $quote): void
    {
        $preview = DB::table('team_membership_transfers')->where('id', $transferId)->first();
        if (!$preview || !$member->exists || (int) $preview->user_id !== (int) $member->id) {
            throw new AuthorizationException();
        }
        $source = Team::query()->findOrFail($preview->source_team_id);
        $target = Team::query()->findOrFail($preview->target_team_id);
        $error = $this->locked($member, $source, $target, function (User $member, Team $source, Team $target, int $capacity) use ($transferId, $code, $quote): ?string {
            $row = DB::table('team_membership_transfers')->where('id', $transferId)->lockForUpdate()->first();
            if (!$row || (int) $row->user_id !== (int) $member->id || (int) $row->source_team_id !== (int) $source->id
                || (int) $row->target_team_id !== (int) $target->id || $row->status !== 'pending') {
                return 'Transfer challenge is no longer available.';
            }
            // Only the participant sees private challenge updates; a rollback drops the hint.
            app(TeamRealtime::class)->usersChanged([(int) $member->id]);
            if (CarbonImmutable::parse($row->expires_at)->lte(now())) {
                $this->finish($transferId, 'expired');

                return 'Transfer challenge expired.';
            }
            if (!$member->hasVerifiedPhone() || !hash_equals($row->phone_digest, $this->digest((string) $member->phone))) {
                $this->finish($transferId, 'superseded');

                return 'Verified phone has changed.';
            }
            if (!preg_match('/^\d{6}$/D', $code) || !$row->code_digest || !hash_equals($row->code_digest, $this->challengeDigest($transferId, $code, $quote))) {
                $attempts = (int) $row->attempts + 1;
                DB::table('team_membership_transfers')->where('id', $transferId)->update(['attempts' => $attempts, 'updated_at' => now()]);
                if ($attempts >= self::MAX_ATTEMPTS) {
                    $this->finish($transferId, 'locked');
                }

                return 'Invalid transfer code.';
            }
            $membership = $this->validateDestination($member, $source, $target, $capacity, $row->request_id === null ? null : (int) $row->request_id, $quote);
            if ((int) $membership->id !== (int) $row->source_membership_id) {
                $this->fail('Original membership has changed.');
            }
            $this->departure->detachLocked($member, $member, $source, 'transferred_out');
            $target->members()->attach($member->id, ['game_id' => $target->game_id]);
            // Payment, source departure, destination admission and challenge completion are atomic.
            if ($quote !== null) {
                app(TeamMembershipPeriod::class)->purchase($member, $target, $quote['revision_id'], $quote['amount'], 0, 'transfer-'.$transferId);
            }
            DB::table('team_membership_events')->insert([
                'team_id' => $target->id, 'user_id' => $member->id, 'actor_id' => $member->id, 'event' => 'transferred_in', 'request_id' => $row->request_id,
                'details' => json_encode(['transfer_id' => $transferId, 'source_team_id' => $source->id], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
            if ($row->request_id !== null) {
                DB::table('team_membership_requests')->where('id', $row->request_id)
                    ->update(['status' => 'accepted', 'updated_at' => now()]);
                DB::table('team_membership_events')->insert([
                    'team_id' => $target->id, 'user_id' => $member->id, 'actor_id' => $member->id,
                    'request_id' => $row->request_id, 'event' => 'accepted',
                    'details' => json_encode(['transfer_id' => $transferId], JSON_THROW_ON_ERROR), 'created_at' => now(),
                ]);
            }
            $this->finish($transferId, 'completed');
            app(TeamRealtime::class)->teamChanged($target);
            app(TeamRealtime::class)->publicChanged($target);

            return null;
        });
        // Failed OTP attempts must commit, not roll back with the validation error.
        if ($error !== null) {
            $this->fail($error);
        }
    }

    private function locked(User $member, Team $source, Team $target, callable $operation): mixed
    {
        if (!$member->exists || !$source->exists || !$target->exists || (int) $source->id === (int) $target->id
            || (int) $source->game_id !== (int) $target->game_id) {
            $this->fail('Transfer requires distinct teams in the same game.');
        }

        return DB::transaction(function () use ($member, $source, $target, $operation) {
            $context = $this->settings->lockGameAndSettings($source->game()->firstOrFail());
            $game = $context['game'];
            $member = User::query()->lockForUpdate()->findOrFail($member->id);
            if ($member->inactive || $member->isFullyBlocked()) {
                throw new AuthorizationException();
            }
            $teams = Team::query()->whereIn('id', [$source->id, $target->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $source = $teams->get($source->id);
            $target = $teams->get($target->id);
            if (!$source || !$target || (int) $source->game_id !== (int) $game->id || (int) $target->game_id !== (int) $game->id
                || !$source->isActive() || !$target->isActive() || !$game->teams_enabled || !$game->publish) {
                $this->fail('Team transfer is unavailable.');
            }

            return $operation($member, $source, $target, $context['settings']['max_members']);
        }, 3);
    }

    private function validateDestination(User $member, Team $source, Team $target, int $capacity, ?int $requestId, ?array $quote): object
    {
        if (app()->environment('testing')) {
            $current = app(TeamMembershipTariff::class)->lockedQuote($target);
            if ($quote === null ? $current['amount'] > 0 : $current !== $quote) {
                $this->fail('Paid destination membership requires confirmation of the current tariff.');
            }
        } elseif ($quote !== null) {
            throw new AuthorizationException();
        }
        if (!$member->hasVerifiedPhone()) {
            $this->fail('A verified phone is required.');
        }
        if ($requestId !== null) {
            $request = DB::table('team_membership_requests')->where('id', $requestId)->lockForUpdate()->first();
            if (!$request || (int) $request->user_id !== (int) $member->id || (int) $request->team_id !== (int) $target->id
                || $request->status !== 'transfer_ready' || CarbonImmutable::parse($request->expires_at)->lte(now())
                || !in_array($request->kind, ['invite', 'request'], true)
                || ($target->membership_mode === 'invite' && $request->kind !== 'invite')) {
                $this->fail('Valid destination consent is required.');
            }
        } elseif ($target->membership_mode !== 'open') {
            $this->fail('Valid destination consent is required.');
        }
        $membership = DB::table('team_memberships')->where('user_id', $member->id)->where('game_id', $source->game_id)->lockForUpdate()->first();
        if (!$membership || (int) $membership->team_id !== (int) $source->id) {
            $this->fail('Original membership not found.');
        }
        if (!DB::table('team_memberships')->where('team_id', $source->id)->orderBy('id')->offset(1)->lockForUpdate()->first(['id'])) {
            $this->fail('The last member requires team lifecycle resolution.');
        }
        if (DB::table('team_memberships')->where('team_id', $target->id)->orderBy('id')->offset($capacity - 1)->lockForUpdate()->first(['id'])) {
            $this->fail('Team capacity reached.');
        }
        $this->rosterLocks->assertMayJoin($member, $target);
        $this->conditions->assertEligible($member, $target->game()->lockForUpdate()->firstOrFail(), $target);

        return $membership;
    }

    /** @return array{revision_id: int, amount: int} */
    private function paidQuote(mixed $revision, mixed $amount): array
    {
        if (!app()->environment('testing')) {
            throw new AuthorizationException();
        }
        if (!is_int($revision) || $revision < 1 || !is_int($amount) || $amount < 1 || $amount > 9_999_999_999_999) {
            $this->fail('Invalid paid transfer quote.');
        }

        return ['revision_id' => $revision, 'amount' => $amount];
    }

    private function challengeDigest(int $id, string $code, ?array $quote): string
    {
        // Preserve the existing digest for free transfers; paid OTPs cannot be
        // replayed through that path or with a different amount/revision.
        return $this->digest($id.':'.$code.($quote === null ? '' : ':paid:'.$quote['revision_id'].':'.$quote['amount']));
    }

    private function finish(int $id, string $status): void
    {
        DB::table('team_membership_transfers')->where('id', $id)
            ->update(['status' => $status, 'code_digest' => null, 'updated_at' => now()]);
    }

    private function digest(string $value): string
    {
        $key = config('app.key');
        if (!is_string($key) || $key === '') {
            throw new \RuntimeException('Application key is required.');
        }

        return hash_hmac('sha256', 'team-transfer:'.$value, $key);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['transfer' => $message]);
    }
}

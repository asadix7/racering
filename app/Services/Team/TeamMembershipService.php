<?php

namespace App\Services\Team;

use App\Enums\TeamCaptainPermission;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\Finance\TeamMembershipPeriod;
use App\Services\Team\Finance\TeamMembershipTariff;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class TeamMembershipService
{
    public function __construct(private TeamSettings $settings, private TeamMembershipConditions $conditions, private TeamRosterLocks $rosterLocks)
    {
    }

    public function configure(User $actor, Team $team, string $mode, array $conditions = []): void
    {
        Validator::make(['mode' => $mode], ['mode' => ['required', 'in:open,approval,invite']])->validate();
        $data = ['mode' => $mode, 'conditions' => $this->conditions->normalize($conditions)];
        $this->locked($actor, $actor, $team, function (User $actor, User $member, Team $team, int $capacity) use ($data): void {
            Gate::forUser($actor)->authorize('update', $team);
            $before = ['mode' => $team->membership_mode, 'conditions' => $this->conditions->decode($team->membership_conditions)];
            if ($before == $data) {
                return;
            }
            $team->forceFill([
                'membership_mode' => $data['mode'],
                'membership_conditions' => $data['conditions'] === [] ? null : json_encode($data['conditions'], JSON_THROW_ON_ERROR),
            ])->save();
            $this->record($actor, $actor, $team, 'settings_changed', null, ['before' => $before, 'after' => $data]);
            if ($before['mode'] !== $data['mode']) {
                app(TeamRealtime::class)->publicChanged($team);
            }
        });
    }

    public function join(User $member, Team $team): void
    {
        $this->locked($member, $member, $team, function (User $actor, User $member, Team $team, int $capacity): void {
            if ($team->membership_mode !== 'open') {
                $this->fail('عضویت آزاد در این تیم در دسترس نیست.');
            }
            $this->admit($actor, $member, $team, $capacity);
        });
    }

    /** paid open admission; membership and payment commit together. */
    public function joinPaid(User $member, Team $team, mixed $revision, mixed $amount, mixed $key): object
    {

        return $this->locked($member, $member, $team, function (User $actor, User $member, Team $team, int $capacity) use ($revision, $amount, $key): object {
            $periods = app(TeamMembershipPeriod::class);
            if (DB::table('team_memberships')->where('team_id', $team->id)->where('user_id', $member->id)->lockForUpdate()->first(['id'])) {
                return $periods->purchase($member, $team, $revision, $amount, 0, $key, true);
            }
            if ($team->membership_mode !== 'open') {
                $this->fail('عضویت آزاد در این تیم در دسترس نیست.');
            }
            $this->admit($actor, $member, $team, $capacity, null, true);

            return $periods->purchase($member, $team, $revision, $amount, 0, $key);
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
                $this->fail('ارسال درخواست عضویت برای این تیم در دسترس نیست.');
            }
            $this->eligible($member, $team, $capacity, true);
            $query = DB::table('team_membership_requests')->where('team_id', $team->id)
                ->where('user_id', $member->id)->whereIn('status', ['pending', 'transfer_ready']);
            foreach ((clone $query)->where('expires_at', '<=', now())->lockForUpdate()->get(['id']) as $expired) {
                DB::table('team_membership_requests')->where('id', $expired->id)->update(['status' => 'expired', 'updated_at' => now()]);
                $this->record($actor, $member, $team, 'expired', (int) $expired->id, ['source' => 'request_retry', 'reason' => 'deadline']);
            }
            if ($query->lockForUpdate()->first(['id'])) {
                $this->fail('درخواست عضویت یا دعوت‌نامه‌ای در انتظار پاسخ وجود دارد.');
            }
            $id = DB::table('team_membership_requests')->insertGetId([
                'team_id' => $team->id, 'user_id' => $member->id, 'actor_id' => $actor->id,
                'kind' => $kind, 'status' => 'pending', 'expires_at' => now()->addDays(7),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->record($actor, $member, $team, $kind, $id);
            app(TeamMembershipNotices::class)->offered($actor, $member, $team, $id, $kind);

            return $id;
        });
    }

    public function resolve(User $actor, int $requestId, bool $accept): void
    {
        $request = DB::table('team_membership_requests')->where('id', $requestId)->first();
        if (!$request) {
            $this->fail('درخواست عضویت یافت نشد.');
        }
        $team = Team::query()->findOrFail($request->team_id);
        $member = User::query()->findOrFail($request->user_id);
        $this->locked($actor, $member, $team, function (User $actor, User $member, Team $team, int $capacity) use ($requestId, $accept): void {
            $request = DB::table('team_membership_requests')->where('id', $requestId)->lockForUpdate()->first();
            if (!$request || (int) $request->team_id !== (int) $team->id || (int) $request->user_id !== (int) $member->id) {
                $this->fail('درخواست عضویت یافت نشد.');
            }
            if ($request->kind === 'invite') {
                if ((int) $actor->id !== (int) $member->id) {
                    throw new AuthorizationException();
                }
            } else {
                $this->authorizeManager($actor, $team);
            }
            if ($request->status !== 'pending' || CarbonImmutable::parse($request->expires_at)->lte(now())) {
                $this->fail('این درخواست عضویت دیگر در انتظار پاسخ نیست.');
            }
            $status = $accept ? 'accepted' : 'rejected';
            if ($accept) {
                $current = DB::table('team_memberships')->where('user_id', $member->id)->where('game_id', $team->game_id)->lockForUpdate()->first();
                if ($current && (int) $current->team_id !== (int) $team->id) {
                    $this->eligible($member, $team, $capacity, true);
                    // Destination consent only; the member must complete a separate SMS transfer.
                    $status = 'transfer_ready';
                } else {
                    $this->admit($actor, $member, $team, $capacity, $requestId);
                }
            }
            DB::table('team_membership_requests')->where('id', $requestId)->update(['status' => $status, 'updated_at' => now()]);
            $this->record($actor, $member, $team, $status, $requestId);
            app(TeamMembershipNotices::class)->responded($actor, $member, $team, $request, $status);
        });
    }

    /** destination consent; never debits the applicant's wallet. */
    public function approvePaidRequest(User $actor, int $requestId): void
    {
        $preview = $this->paidRequestPreview($requestId);
        $team = Team::query()->findOrFail($preview->team_id);
        $member = User::query()->findOrFail($preview->user_id);

        $this->locked($actor, $member, $team, function (User $actor, User $member, Team $team, int $capacity) use ($requestId): void {
            $this->authorizeManager($actor, $team);
            $request = $this->paidRequestLocked($requestId, $member, $team);
            if ($request->kind !== 'request' || $team->membership_mode !== 'approval'
                || $request->status !== 'pending' || CarbonImmutable::parse($request->expires_at)->lte(now())
                || app(TeamMembershipTariff::class)->lockedQuote($team)['amount'] <= 0) {
                $this->fail('تأیید عضویت پولی در دسترس نیست.');
            }
            $this->eligible($member, $team, $capacity, true);
            $current = DB::table('team_memberships')->where('user_id', $member->id)->where('game_id', $team->game_id)->lockForUpdate()->first(['team_id']);
            if ($current && (int) $current->team_id !== (int) $team->id) {
                DB::table('team_membership_requests')->where('id', $requestId)->update(['status'=>'transfer_ready','updated_at'=>now()]);
                $this->record($actor, $member, $team, 'transfer_ready', $requestId);
                app(TeamMembershipNotices::class)->responded($actor, $member, $team, $request, 'transfer_ready');
                return;
            }
            if (!$this->paidRequestEvent($requestId, $member, $team, 'payment_approved')) {
                $this->record($actor, $member, $team, 'payment_approved', $requestId);
                app(\App\Services\Team\Finance\TeamMembershipNotifications::class)->approved($member, $team);
            }
        });
    }

    /** Test-only: the recipient/applicant alone consents to the current quote. */
    public function acceptPaidRequest(User $member, int $requestId, mixed $revision, mixed $amount, mixed $key): object
    {
        if (!$member->exists) {
            throw new AuthorizationException();
        }
        $preview = $this->paidRequestPreview($requestId);
        if ((int) $preview->user_id !== (int) $member->id) {
            throw new AuthorizationException();
        }
        $team = Team::query()->findOrFail($preview->team_id);

        return $this->locked($member, $member, $team, function (User $actor, User $member, Team $team, int $capacity) use ($requestId, $revision, $amount, $key): object {
            $request = $this->paidRequestLocked($requestId, $member, $team);
            $periods = app(TeamMembershipPeriod::class);
            if ($request->status === 'accepted') {
                $event = $this->paidRequestEvent($requestId, $member, $team, 'payment_accepted');
                $details = $event ? json_decode($event->details ?? '', true) : null;
                if (!is_array($details) || !is_string($key) || ($details['operation_key'] ?? null) !== $key) {
                    $this->fail('پذیرش پولی مرتبط با این درخواست یافت نشد.');
                }
                $period = $periods->purchase($member, $team, $revision, $amount, 0, $key, true);
                if (($details['period_id'] ?? null) !== (int) $period->id) {
                    $this->fail('سوابق پذیرش پولی نیازمند بررسی است.');
                }

                return $period;
            }
            if ($request->status !== 'pending' || CarbonImmutable::parse($request->expires_at)->lte(now())) {
                $this->fail('این درخواست عضویت دیگر در انتظار پاسخ نیست.');
            }
            if ($request->kind === 'request') {
                if ($team->membership_mode !== 'approval'
                    || !$this->paidRequestEvent($requestId, $member, $team, 'payment_approved')) {
                    $this->fail('تأیید عضویت در تیم مقصد لازم است.');
                }
            } elseif ($request->kind !== 'invite') {
                $this->fail('نوع درخواست عضویت معتبر نیست.');
            }
            // Existing memberships and transfers require separate workflows.
            // Admission rechecks eligibility, capacity and roster constraints.
            $this->admit($actor, $member, $team, $capacity, $requestId, true);
            $period = $periods->purchase($member, $team, $revision, $amount, 0, $key);
            DB::table('team_membership_requests')->where('id', $requestId)
                ->update(['status' => 'accepted', 'updated_at' => now()]);
            $this->record($actor, $member, $team, 'payment_accepted', $requestId, [
                'period_id' => (int) $period->id, 'operation_key' => $key,
            ]);
            $this->record($actor, $member, $team, 'accepted', $requestId);
            // Paid applicants already receive the existing payment notice.
            // Only an invitation needs a response to its original sender here.
            if ($request->kind === 'invite') {
                app(TeamMembershipNotices::class)->responded($actor, $member, $team, $request, 'accepted');
            }

            return $period;
        });
    }

    private function paidRequestPreview(int $requestId): object
    {
        $request = DB::table('team_membership_requests')->where('id', $requestId)->first();
        if (!$request) {
            $this->fail('درخواست عضویت یافت نشد.');
        }

        return $request;
    }

    private function paidRequestLocked(int $requestId, User $member, Team $team): object
    {
        $request = DB::table('team_membership_requests')->where('id', $requestId)->lockForUpdate()->first();
        if (!$request || (int) $request->team_id !== (int) $team->id || (int) $request->user_id !== (int) $member->id) {
            $this->fail('درخواست عضویت یافت نشد.');
        }

        return $request;
    }

    private function paidRequestEvent(int $requestId, User $member, Team $team, string $event): ?object
    {
        return DB::table('team_membership_events')->where('request_id', $requestId)
            ->where('team_id', $team->id)->where('user_id', $member->id)
            ->where('event', $event)->lockForUpdate()->first();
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
            if (!$team->isActive() || !$game->teams_enabled || !$game->publish || (int) $team->game_id !== (int) $game->id) {
                $this->fail('عضویت در این تیم در دسترس نیست.');
            }

            return $operation($actor, $member, $team, $context['settings']['max_members']);
        }, 3);
    }

    private function authorizeManager(User $actor, Team $team): void
    {
        Gate::forUser($actor)->authorize('hasCaptainCapability', [$team, TeamCaptainPermission::ManageMembership]);
    }

    private function admit(User $actor, User $member, Team $team, int $capacity, ?int $requestId = null, bool $paid = false): void
    {
        if (!$paid && app(TeamMembershipTariff::class)->lockedQuote($team)['amount'] > 0) {
            $this->fail('عضویت پولی نیازمند تأیید و پرداخت صریح است.');
        }
        $this->eligible($member, $team, $capacity);
        $team->members()->attach($member->id, ['game_id' => $team->game_id]);
        $this->record($actor, $member, $team, 'joined', $requestId);
        app(TeamRealtime::class)->publicChanged($team);
    }

    private function eligible(User $member, Team $team, int $capacity, bool $allowTransfer = false): void
    {
        if ($member->inactive || $member->isFullyBlocked()) {
            $this->fail('کاربر شرایط لازم برای عضویت را ندارد.');
        }
        $current = DB::table('team_memberships')->where('user_id', $member->id)->where('game_id', $team->game_id)
            ->lockForUpdate()->first(['id', 'team_id']);
        if ($current && (!$allowTransfer || (int) $current->team_id === (int) $team->id)) {
            $this->fail('کاربر در این بازی عضو تیم دیگری است.');
        }
        if (DB::table('team_memberships')->where('team_id', $team->id)->orderBy('id')
            ->offset($capacity - 1)->lockForUpdate()->first(['id'])) {
            $this->fail('ظرفیت اعضای تیم تکمیل شده است.');
        }
        $this->rosterLocks->assertMayJoin($member, $team);
        $this->conditions->assertEligible($member, $team->game()->lockForUpdate()->firstOrFail(), $team);
    }

    private function record(User $actor, User $member, Team $team, string $event, ?int $requestId = null, ?array $details = null): void
    {
        DB::table('team_membership_events')->insert([
            'team_id' => $team->id, 'user_id' => $member->id, 'actor_id' => $actor->id,
            'event' => $event, 'request_id' => $requestId,
            'details' => $details === null ? null : json_encode($details, JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
        app(TeamRealtime::class)->teamChanged($team, [(int) $actor->id, (int) $member->id],
            !in_array($event, ['joined', 'settings_changed'], true));
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['membership' => $message]);
    }
}

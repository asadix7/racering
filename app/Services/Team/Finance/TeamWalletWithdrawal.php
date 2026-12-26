<?php

namespace App\Services\Team\Finance;

use App\Enums\TeamCaptainPermission;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamRealtime;
use App\Services\Team\TeamSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Internal test-only workflow. No external bank transfer is performed. */
final class TeamWalletWithdrawal
{
    public function __construct(private TeamWalletLedger $ledger, private TeamSettings $settings)
    {
    }

    /** Request reserves available funds. The verified bank destination is always the owner's. */
    public function request(User $actor, Team $team, string $cardId, mixed $amount, string $key): object
    {
        $this->guard($actor, $team);
        if (!is_int($amount) || $amount < 1 || $amount > TeamWalletLedger::MAX_AMOUNT
            || !preg_match('/\A[a-z0-9][a-z0-9_-]{0,47}\z/D', $key)) {
            $this->fail('اطلاعات برداشت معتبر نیست.');
        }

        return DB::transaction(function () use ($actor, $team, $cardId, $amount, $key): object {
            $this->settings->lockGameAndSettings($team->game()->firstOrFail());
            $preview = Team::findOrFail($team->id);
            $users = User::query()->whereIn('id', [$actor->id, $preview->owner_id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $actor = $users->get($actor->id);
            $owner = $users->get($preview->owner_id);
            $team = Team::query()->lockForUpdate()->findOrFail($team->id);
            if (!$actor || !$owner || (int) $team->owner_id !== (int) $owner->id || !$team->isActive()) {
                throw new AuthorizationException();
            }
            Gate::forUser($actor)->authorize('hasCaptainCapability', [$team, TeamCaptainPermission::RequestWithdrawal]);
            $destination = $this->destination($owner, $cardId);
            $reference = 'withdrawal:'.$key;
            $previous = $this->requestEvent($team, $reference);
            if ($previous) {
                $data = $this->details($previous);
                if ((int) $previous->actor_id !== (int) $actor->id || ($data['amount'] ?? null) !== $amount
                    || !$this->sameDestination($data['destination'] ?? null, $destination) || (int) $previous->user_id !== (int) $owner->id) {
                    $this->fail('شناسه درخواست قبلاً با اطلاعات متفاوت ثبت شده است.');
                }
                return $previous;
            }

            // Explicit limits are mandatory; missing configuration fails closed.
            $min = config('teams.withdrawal_min');
            $max = config('teams.withdrawal_max');
            $count = config('teams.withdrawal_daily_limit');
            if (!is_int($min) || !is_int($max) || !is_int($count) || $min < 1 || $max < $min || $count < 1
                || $max > TeamWalletLedger::MAX_AMOUNT || $amount < $min || $amount > $max) {
                $this->fail('سقف و کف برداشت باید تنظیم شود.');
            }
            if (DB::table('team_membership_events')->where('team_id', $team->id)->where('event', 'wallet_withdraw_requested')
                ->where('created_at', '>=', now()->startOfDay())->count() >= $count) {
                $this->fail('سقف تعداد درخواست برداشت امروز تکمیل شده است.');
            }
            $reserve = $this->ledger->reserve($team, $actor, $amount, $reference, $reference.':reserve');
            $id = $this->record($team, $owner, $actor, 'wallet_withdraw_requested', [
                'reference' => $reference, 'amount' => $amount, 'destination' => $destination,
                'reserve_id' => (int) $reserve->id,
            ]);
            app(TeamRealtime::class)->usersChanged([(int) $owner->id, (int) $actor->id]);
            return DB::table('team_membership_events')->find($id);
        }, 3);
    }

    /** Admin approval records consent only; does not capture reserved money. */
    public function approve(User $admin, Team $team, int $requestId): object
    {
        return $this->resolve($admin, $team, $requestId, 'approved', null);
    }

    /** Explicit confirmation of externally completed manual settlement; no payout API. */
    public function settle(User $admin, Team $team, int $requestId, string $bankReference): object
    {
        $bankReference = trim($bankReference);
        if (!preg_match('/\A[A-Za-z0-9_-]{6,80}\z/D', $bankReference)) {
            $this->fail('شناسه تسویه معتبر نیست.');
        }
        return $this->resolve($admin, $team, $requestId, 'settled', $bankReference);
    }

    public function reject(User $admin, Team $team, int $requestId): object
    {
        return $this->resolve($admin, $team, $requestId, 'rejected', null);
    }

    private function resolve(User $admin, Team $team, int $requestId, string $action, ?string $bankReference): object
    {
        $this->guard($admin, $team);
        if (!$admin->isSuperAdmin()) {
            throw new AuthorizationException();
        }
        return DB::transaction(function () use ($admin, $team, $requestId, $action, $bankReference): object {
            $this->settings->lockGameAndSettings($team->game()->firstOrFail());
            $preview = DB::table('team_membership_events')->where('team_id', $team->id)->where('event', 'wallet_withdraw_requested')->find($requestId);
            if (!$preview) {
                $this->fail('درخواست برداشت یافت نشد.');
            }
            $users = User::withTrashed()->whereIn('id', [$admin->id, $preview->user_id, $preview->actor_id])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $admin = $users->get($admin->id);
            $owner = $users->get($preview->user_id);
            $requester = $users->get($preview->actor_id);
            $team = Team::query()->lockForUpdate()->findOrFail($team->id);
            if (!$admin || $admin->trashed() || $admin->inactive || $admin->isFullyBlocked() || !$admin->isSuperAdmin() || !$owner) {
                throw new AuthorizationException();
            }
            $request = DB::table('team_membership_events')->where('team_id', $team->id)->where('event', 'wallet_withdraw_requested')->lockForUpdate()->find($requestId);
            if (!$request) {
                $this->fail('درخواست برداشت یافت نشد.');
            }
            $data = $this->details($request);
            $reference = $data['reference'];
            $amount = $data['amount'];
            $events = DB::table('team_membership_events')->where('team_id', $team->id)
                ->where('details->request_id', $requestId)->whereIn('event', ['wallet_withdraw_approved', 'wallet_withdraw_settled', 'wallet_withdraw_rejected'])
                ->lockForUpdate()->get()->keyBy('event');
            $event = 'wallet_withdraw_'.$action;
            if ($events->has($event)) {
                $existing = $events->get($event);
                if ($action === 'settled' && ($this->details($existing)['bank_reference'] ?? null) !== $bankReference) {
                    $this->fail('شناسه تسویه متفاوت است.');
                }
                return $existing;
            }
            if ($events->has('wallet_withdraw_settled') || $events->has('wallet_withdraw_rejected')) {
                $this->fail('درخواست قبلاً تعیین تکلیف شده است.');
            }
            if ($action !== 'rejected') {
                if ((int) $team->owner_id !== (int) $owner->id || !$requester || $requester->trashed() || !$team->isActive()) {
                    $this->fail('مالکیت یا مجوز درخواست تغییر کرده است.');
                }
                Gate::forUser($requester)->authorize('hasCaptainCapability', [$team, TeamCaptainPermission::RequestWithdrawal]);
                if (!$this->sameDestination($data['destination'], $this->destination($owner, $data['destination']['card_id']))) {
                    $this->fail('مقصد تأییدشده تغییر کرده است.');
                }
            }
            $ledgerId = null;
            if ($action === 'settled') {
                if (!$events->has('wallet_withdraw_approved')) {
                    $this->fail('ابتدا درخواست باید تأیید شود.');
                }
                // Settings lock serializes bank-reference uniqueness across teams.
                if (DB::table('team_membership_events')->where('event', 'wallet_withdraw_settled')
                    ->where('details->bank_reference', $bankReference)->exists()) {
                    $this->fail('شناسه تسویه قبلاً استفاده شده است.');
                }
                $ledgerId = (int) $this->ledger->capture($team, $admin, $amount, $reference, $reference.':capture')->id;
            } elseif ($action === 'rejected') {
                $ledgerId = (int) $this->ledger->release($team, $admin, $amount, $reference, $reference.':release')->id;
            }
            $id = $this->record($team, $owner, $admin, $event, [
                'request_id' => $requestId, 'reference' => $reference, 'amount' => $amount,
                'ledger_id' => $ledgerId, 'bank_reference' => $bankReference,
            ]);
            app(TeamRealtime::class)->usersChanged([(int) $owner->id, (int) $request->actor_id]);
            return DB::table('team_membership_events')->find($id);
        }, 3);
    }

    private function destination(User $owner, string $cardId): array
    {
        if ($owner->trashed() || $owner->inactive || $owner->isFullyBlocked() || !$owner->identified()) {
            throw new AuthorizationException();
        }
        $card = $owner->cards()->where('status', 1)->lockForUpdate()->find($cardId);
        if (!$card || !is_string($card->iban) || !(new \App\Rules\api\shebaValidation())->passes('iban', $card->iban)) {
            $this->fail('شبای تأییدشده مالک الزامی است.');
        }
        // Never store the full bank number in the membership audit log.
        return ['card_id' => (string) $card->id, 'digest' => hash_hmac('sha256', (string) $card->iban, (string) config('app.key'))];
    }

    /** MySQL JSON object key order is not guaranteed. Compare values strictly. */
    private function sameDestination(mixed $stored, array $current): bool
    {
        return is_array($stored) && count($stored) === 2
            && ($stored['card_id'] ?? null) === $current['card_id']
            && is_string($stored['digest'] ?? null)
            && hash_equals($current['digest'], $stored['digest']);
    }

    private function requestEvent(Team $team, string $reference): ?object
    {
        return DB::table('team_membership_events')->where('team_id', $team->id)->where('event', 'wallet_withdraw_requested')
            ->where('details->reference', $reference)->lockForUpdate()->first();
    }

    private function record(Team $team, User $owner, User $actor, string $event, array $data): int
    {
        return DB::table('team_membership_events')->insertGetId([
            'team_id' => $team->id, 'user_id' => $owner->id, 'actor_id' => $actor->id,
            'event' => $event, 'details' => json_encode($data, JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
    }

    private function details(object $row): array
    {
        return json_decode($row->details, true, 512, JSON_THROW_ON_ERROR);
    }

    private function guard(User $actor, Team $team): void
    {
        if (!app()->environment('testing') || !$actor->exists || !$team->exists) {
            throw new AuthorizationException();
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['withdrawal' => $message]);
    }
}

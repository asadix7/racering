<?php

namespace App\Services\Team\Finance;

use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Internal accounting primitive. Caller must be an
 * authorized domain payment workflow, never an HTTP request with arbitrary
 * credit/debit input. No personal wallet or gateway mutation in 07.0.
 * All amounts are whole tomans, bounded below PHP integer overflow.
 */
final class TeamWalletLedger
{
    public const MAX_AMOUNT = 999_999_999_999_999;

    public function credit(Team $team, User $actor, mixed $amount, PaymentOrigin $origin, string $reference, string $key): object
    {
        return $this->post($team, $actor, $amount, $origin, $reference, $key, 'credit');
    }

    public function debit(Team $team, User $actor, mixed $amount, string $reference, string $key): object
    {
        return $this->post($team, $actor, $amount, PaymentOrigin::team($team->id), $reference, $key, 'debit');
    }

    public function reserve(Team $team, User $actor, mixed $amount, string $reference, string $key): object
    {
        return $this->post($team, $actor, $amount, PaymentOrigin::team($team->id), $reference, $key, 'reserve');
    }

    public function release(Team $team, User $actor, mixed $amount, string $reference, string $key): object
    {
        return $this->post($team, $actor, $amount, PaymentOrigin::team($team->id), $reference, $key, 'release');
    }

    public function releaseRejectedWithdrawal(Team $team, User $admin, int $requestId): object
    {
        if (DB::transactionLevel() === 0 || !$admin->isSuperAdmin() || $admin->inactive || $admin->isFullyBlocked()) {
            throw new AuthorizationException();
        }
        $request = DB::table('team_membership_events')->where('team_id',$team->id)
            ->where('event','wallet_withdraw_requested')->lockForUpdate()->find($requestId);
        if (!is_object($request)) {
            $this->fail('درخواست برداشت معتبر نیست.');
        }
        $data = json_decode($request->details,true,512,JSON_THROW_ON_ERROR);
        $reference = $data['reference'] ?? '';
        $amount = $data['amount'] ?? null;
        if (!is_string($reference) || !str_starts_with($reference,'withdrawal:') || !is_int($amount)
            || DB::table('team_membership_events')->where('team_id',$team->id)
                ->where('event','wallet_withdraw_settled')->where('details->request_id',$requestId)->exists()) {
            $this->fail('رزرو برداشت معتبر نیست.');
        }
        $reserve = DB::table('team_wallet_entries')->where('team_id',$team->id)
            ->where('id',$data['reserve_id'] ?? 0)->where('kind','reserve')->where('reference',$reference)
            ->lockForUpdate()->first();
        if (!$reserve || (int) $reserve->amount !== $amount || $reserve->operation_key !== $reference.':reserve') {
            $this->fail('سابقه رزرو برداشت معتبر نیست.');
        }
        return $this->post($team,$admin,$amount,PaymentOrigin::team((int) $team->id),
            $reference,$reference.':release','release',true);
    }

    public function capture(Team $team, User $actor, mixed $amount, string $reference, string $key): object
    {
        return $this->post($team, $actor, $amount, PaymentOrigin::team($team->id), $reference, $key, 'capture');
    }

    /** Internal credit of an already verified historical competition liability. No arbitrary HTTP credit. */
    public function returnCompetitionFunds(Team $team, User $actor, int $amount, string $participantId, string $operation): object
    {
        if (DB::transactionLevel() === 0 || !\Illuminate\Support\Str::isUuid($participantId)
            || !in_array($operation, ['withdraw', 'cancel', 'settle'], true)) {
            throw new AuthorizationException();
        }
        $payment = DB::table('team_competition_payments')->where('participant_id', $participantId)->lockForUpdate()->first();
        $expected = $payment ? match ($operation) {
            'withdraw' => intdiv((int) $payment->amount * (int) $payment->refund_percentage, 100),
            'cancel', 'settle' => (int) $payment->amount - (int) $payment->refunded_amount,
        } : 0;
        if (!$payment || $payment->source_kind !== 'team' || (int) $payment->source_team_id !== (int) $team->id
            || $expected !== $amount || !in_array($payment->status, $operation === 'withdraw' ? ['held'] : ['held', 'withdrawn'], true)) {
            $this->fail('تعهد مالی مبدأ معتبر نیست.');
        }
        $reference = 'competition-entry:'.$participantId;
        return $this->post($team, $actor, $amount, PaymentOrigin::team((int) $team->id),
            $reference, $reference.':'.$operation, 'credit', true);
    }

    private function post(Team $team, User $actor, mixed $amount, PaymentOrigin $origin, string $reference, string $key, string $kind, bool $historicalReturn = false): object
    {
        if (!$team->exists || !$actor->exists) {
            throw new AuthorizationException();
        }
        if (!is_int($amount) || $amount < 1 || $amount > self::MAX_AMOUNT
            || !preg_match('/\A[a-zA-Z0-9:_\-.]{1,100}\z/D', $reference)
            || !preg_match('/\A[a-zA-Z0-9:_\-.]{1,100}\z/D', $key)) {
            $this->fail('مبلغ صحیح یا شناسه عملیات معتبر نیست.');
        }

        return DB::transaction(function () use ($team, $actor, $amount, $origin, $reference, $key, $kind, $historicalReturn): object {
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $team = Team::query()->lockForUpdate()->findOrFail($team->id);
            if ($actor->inactive || $actor->isFullyBlocked()) {
                throw new AuthorizationException();
            }
            DB::table('team_wallets')->insertOrIgnore(['team_id' => $team->id,
                'available' => 0, 'reserved' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $wallet = DB::table('team_wallets')->where('team_id', $team->id)->lockForUpdate()->first();
            $existing = DB::table('team_wallet_entries')->where('team_id', $team->id)
                ->where('operation_key', $key)->lockForUpdate()->first();
            if ($existing) {
                if ($existing->operation_key !== $key || $existing->reference !== $reference || $existing->kind !== $kind
                    || (int) $existing->amount !== $amount || (int) $existing->actor_id !== (int) $actor->id
                    || $existing->source_kind !== $origin->kind
                    || ($existing->source_user_id === null ? null : (int) $existing->source_user_id) !== $origin->userId
                    || ($existing->source_team_id === null ? null : (int) $existing->source_team_id) !== $origin->teamId) {
                    $this->fail('شناسه عملیات قبلاً با اطلاعات متفاوت ثبت شده است.');
                }
                return $existing;
            }
            if (!$team->isActive() && !($historicalReturn && $team->lifecycle_status === 'suspended')) {
                $this->fail('کیف پول تیم غیرفعال است.');
            }
            $reservation = null;
            if (in_array($kind, ['reserve', 'release', 'capture'], true)) {
                $reservation = DB::table('team_wallet_reservations')->where('team_id', $team->id)
                    ->where('reference', $reference)->lockForUpdate()->first();
                if ($kind === 'reserve' ? $reservation !== null
                    : (!$reservation || $reservation->reference !== $reference || $reservation->status !== 'reserved'
                        || (int) $reservation->amount !== $amount)) {
                    $this->fail('رزرو نامعتبر است یا قبلاً تعیین تکلیف شده است.');
                }
            }
            [$da, $dr] = match ($kind) {
                'credit' => [$amount, 0],
                'debit' => [-$amount, 0],
                'reserve' => [-$amount, $amount],
                'release' => [$amount, -$amount],
                'capture' => [0, -$amount],
            };
            $available = (int) $wallet->available + $da;
            $reserved = (int) $wallet->reserved + $dr;
            if ($available < 0 || $reserved < 0 || $available + $reserved > self::MAX_AMOUNT) {
                $this->fail('موجودی آزاد یا رزرو کافی نیست یا سقف عددی تجاوز شده است.');
            }
            $reservationId = $reservation?->id;
            if ($kind === 'reserve') {
                $reservationId = DB::table('team_wallet_reservations')->insertGetId([
                    'team_id' => $team->id, 'reference' => $reference, 'amount' => $amount,
                    'status' => 'reserved', 'created_at' => now(), 'updated_at' => now(),
                ]);
            } elseif ($reservation) {
                DB::table('team_wallet_reservations')->where('id', $reservation->id)
                    ->update(['status' => $kind === 'release' ? 'released' : 'captured', 'updated_at' => now()]);
            }
            $id = DB::table('team_wallet_entries')->insertGetId(array_merge($origin->fields(), [
                'team_id' => $team->id, 'actor_id' => $actor->id, 'reservation_id' => $reservationId,
                'operation_key' => $key, 'kind' => $kind, 'amount' => $amount, 'reference' => $reference,
                'available_delta' => $da, 'reserved_delta' => $dr,
                'available_after' => $available, 'reserved_after' => $reserved, 'created_at' => now(),
            ]));
            DB::table('team_wallets')->where('team_id', $team->id)->update([
                'available' => $available, 'reserved' => $reserved, 'updated_at' => now(),
            ]);
            return DB::table('team_wallet_entries')->where('id', $id)->first();
        }, 3);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['wallet' => $message]);
    }
}

<?php

namespace App\Services\Competition;

use App\Enums\CompetitionStatus;
use App\Enums\PaymentStatuses;
use App\Enums\TeamCaptainPermission;
use App\Enums\UserRestrictionType;
use App\Models\Competition\Competition;
use App\Models\Game;
use App\Models\Order;
use App\Models\Team;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Order\OrderService;
use App\Services\Team\Finance\TeamMembershipValidity;
use App\Services\Team\TeamMembershipConditions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Server-owned shortfall intent. The bank only funds the personal wallet; enrollment is a separate atomic operation. */
final class TeamCompetitionGateway
{
    public const PREFIX = 'team-entry:';

    public function quote(User $actor, Team $team, Competition $competition, array $starters, array $reserves,
        int $amount, int $percentage): array
    {
        return DB::transaction(function () use ($actor, $team, $competition, $starters, $reserves, $amount, $percentage): array {
            $game = app(TeamCompetitionObligations::class)->lockGame(Game::findOrFail($team->game_id));
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $team = Team::query()->lockForUpdate()->findOrFail($team->id);
            $competition = Competition::query()->lockForUpdate()->findOrFail($competition->id);
            Gate::forUser($actor)->authorize('hasCaptainCapability', [$team, TeamCaptainPermission::RegisterCompetition]);
            if ($actor->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK)) {
                throw new AuthorizationException();
            }
            if (!$game->teams_enabled || !$game->publish || !$team->isActive()
                || !$competition->is_team || !$competition->isVisible() || $competition->is_fake
                || (int) $team->game_id !== (int) $competition->game_id || !$competition->canViewPrivateCompetition($actor)
                || (int) $competition->status !== CompetitionStatus::SIGNING_UP || $competition->end_at
                || !$competition->start_at || now()->gte($competition->start_at)
                || !$competition->registration_deadline || Carbon::parse($competition->registration_deadline)->lte(now())
                || $amount < 1 || (string) $competition->entry_price !== (string) $amount
                || $competition->team_refund_percentage === null || (int) $competition->team_refund_percentage !== $percentage
                || $percentage < 0 || $percentage > 100 || $competition->retryChances()
                || $competition->restrictions()->exists() || $competition->bans()->exists()
                || $competition->remainingCapacity() <= 0
                || $competition->participants()->where('participant_type', '!=', $team->getMorphClass())->exists()
                || $competition->participants()->where('participant_type', $team->getMorphClass())->where('participant_id', $team->id)->exists()) {
                $this->fail('شرایط ثبت‌نام یا مبلغ ورودی تغییر کرده است.');
            }
            app(TeamCompetitionAwardFunding::class)->assertFunded($competition);
            $ids = array_merge($starters, $reserves);
            if (count($starters) !== (int) $competition->team_starter_count || count($starters) < 1
                || $competition->team_reserve_count === null || count($reserves) > (int) $competition->team_reserve_count
                || count(array_unique($ids)) !== count($ids)) {
                $this->fail('ترکیب تیم معتبر نیست.');
            }
            foreach ($ids as $id) {
                $member = User::query()->findOrFail($id);
                if ($member->inactive || $member->isFullyBlocked() || $member->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK)
                    || !DB::table('team_memberships')->where('team_id', $team->id)->where('user_id', $id)->exists()
                    || !app(TeamMembershipValidity::class)->permits($team, (int) $id)) {
                    $this->fail('بازیکنان باید اعضای فعال و مجاز تیم باشند.');
                }
                app(TeamMembershipConditions::class)->assertEligible($member, $game, $team);
            }
            $shortfall = max(0, $amount - (int) $actor->wallet);
            if ($shortfall > 50_000_000) {
                $this->fail('کسری موجودی بیش از سقف پرداخت درگاه است.');
            }
            if ($shortfall === 0) {
                return ['need_payment' => false, 'shortfall' => 0];
            }
            $id = (string) Str::uuid();
            DB::table('team_competition_gateway_intents')->insert([
                'id' => $id, 'actor_id' => $actor->id, 'team_id' => $team->id, 'competition_id' => $competition->id,
                'amount' => $amount, 'percentage' => $percentage, 'shortfall' => $shortfall,
                'starters' => json_encode($starters, JSON_THROW_ON_ERROR), 'reserves' => json_encode($reserves, JSON_THROW_ON_ERROR),
                'status' => 'quoted', 'expires_at' => now()->addHours(2), 'created_at' => now(), 'updated_at' => now(),
            ]);
            return ['need_payment' => true, 'shortfall' => $shortfall, 'intent_id' => $id];
        }, 3);
    }

    /** Dedicated entry point constructs the wallet order server-side; never accepts a raw invoice marker from a client. */
    public function pay(User $actor, string $id): mixed
    {
        return DB::transaction(function () use ($actor, $id) {
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $intent = DB::table('team_competition_gateway_intents')->where('id', $id)->lockForUpdate()->first();
            if (!$intent || (int) $intent->actor_id !== (int) $actor->id || $actor->inactive || $actor->isFullyBlocked()) {
                throw new AuthorizationException();
            }
            if ($intent->status !== 'quoted' || now()->gte($intent->expires_at)) {
                $this->fail('درخواست پرداخت منقضی یا قبلاً استفاده شده است.');
            }
            // If available cash changed, obtain a fresh quote rather than overcharging.
            if (max(0, (int) $intent->amount - (int) $actor->wallet) !== (int) $intent->shortfall) {
                $this->fail('موجودی تغییر کرده است؛ مبلغ را دوباره دریافت کنید.');
            }
            $request = Request::create('/', 'POST', ['amount' => (int) $intent->shortfall,
                'real_amount' => (int) $intent->shortfall, 'wallet' => false, 'wallet_used' => 0,
                'data' => self::PREFIX.$id]);
            // Reuse the production gateway strategy; bypass coupon/session discount inference for this exact quote.
            $result = app(\App\Services\Payment\GatewayPayment::class)->pay($request, $actor);
            $order = Order::query()->where('user_id', $actor->id)->where('invoice_details', serialize(self::PREFIX.$id))
                ->lockForUpdate()->sole();
            if ((int) $order->real_amount !== (int) $intent->shortfall || $order->payed_for !== 'wallet'
                || $order->driver === 'wallet' || (int) $order->getRawOriginal('status') !== PaymentStatuses::PENDING->value
                || (int) $order->wallet_used !== 0 || !$order->transaction_id) {
                $this->fail('سفارش درگاه معتبر نیست.');
            }
            DB::table('team_competition_gateway_intents')->where('id', $id)
                ->update(['order_id' => $order->id, 'status' => 'pending', 'updated_at' => now()]);
            return $result;
        });
    }

    /** Explicit authenticated completion after verified wallet credit. Replays return the original participant. */
    public function complete(User $actor, string $id): array
    {
        return DB::transaction(function () use ($actor, $id): array {
            $preview = DB::table('team_competition_gateway_intents')->where('id', $id)->first();
            if (!$preview || (int) $preview->actor_id !== (int) $actor->id) {
                throw new AuthorizationException();
            }
            $team = Team::findOrFail($preview->team_id);
            app(TeamCompetitionObligations::class)->lockGame(Game::findOrFail($team->game_id));
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $intent = DB::table('team_competition_gateway_intents')->where('id', $id)->lockForUpdate()->first();
            if ($intent->status === 'completed') {
                return ['participant_id' => $intent->participant_id];
            }
            if ($intent->status !== 'pending' || !$intent->order_id || now()->gte($intent->expires_at)) {
                $this->fail('درخواست ثبت‌نام معتبر نیست؛ موجودی شارژشده در کیف پول باقی می‌ماند.');
            }
            $order = Order::query()->lockForUpdate()->findOrFail($intent->order_id);
            $credit = WalletTransaction::query()->where('transactionable_type', morphName($order))
                ->where('transactionable_id', $order->id)->where('user_id', $actor->id)->where('type', WalletTransaction::CREDIT)
                ->where('description', '  افزایش کیف پول ')->lockForUpdate()->first();
            if ((int) $order->user_id !== (int) $actor->id || $order->invoice_details !== self::PREFIX.$id
                || $order->payed_for !== 'wallet' || $order->driver === 'wallet'
                || (int) $order->getRawOriginal('status') !== PaymentStatuses::CONFIRMED->value
                || (int) $order->real_amount !== (int) $intent->shortfall || !$order->transaction_id
                || !$credit || (int) $credit->amount < (int) $intent->shortfall) {
                $this->fail('پرداخت بانکی هنوز تأیید نشده است.');
            }
            $participant = app(TeamCompetitionRegistration::class)->registerPaid($actor, $team,
                Competition::findOrFail($intent->competition_id), json_decode($intent->starters, true, 512, JSON_THROW_ON_ERROR),
                json_decode($intent->reserves, true, 512, JSON_THROW_ON_ERROR), (int) $intent->amount, (int) $intent->percentage);
            DB::table('team_competition_gateway_intents')->where('id', $id)->update([
                'status' => 'completed', 'participant_id' => $participant->id, 'updated_at' => now(),
            ]);
            return ['participant_id' => $participant->id];
        }, 3);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['payment' => $message]);
    }
}

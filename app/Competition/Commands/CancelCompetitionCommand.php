<?php

namespace App\Competition\Commands;

use App\Competition\Interfaces\Command;
use App\Competition\Traits\CancellationAssets;
use App\Enums\FrozenAssetTypes;
use App\Enums\PaymentStatuses;
use App\Models\Competition\Competition;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Notifications\competition\CompetitionCancelledOrganizerNotification;
use App\Services\IncomeService;
use App\Services\Order\OrderRefundService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CancelCompetitionCommand implements Command
{
    use CancellationAssets;

    /**
     * @var mixed
     */
    protected $user;
    protected $request;
    protected int $cancellationPenalty = 0;

    public function __construct(
        Request $request,
        protected  IncomeService $incomeService,
    )
    {
        $this->request = $request;
    }


    /**
     * @param  Competition $competition
     * @return array
     */
    public function execute($competition)
    {
        if ($competition->is_team || Competition::whereKey($competition->id)->where('is_team', 1)->exists()) {
            throw new \LogicException('Team cancellation requires its dedicated settlement workflow.');
        }
        $this->user = Auth()->user();

        if (!$competition->canCancelAction()) {
            throw  new \Exception("مسابقه قبلا لغو شده یا مجوز انجام این کار را  ندارید ");
        }


        $this->cancellationPenalty = 0;
        $dependenciesProcessResult = $this->invokeCancelCompetition($competition, true);
        if (!$dependenciesProcessResult) {
            throw new \Exception('لغو مسابقه انجام نشد، دوباره تلاش کنید');
        }
        $this->changeCompetitionToCansel($competition);

        if ($creator = $competition->creator()) {
            $creator->notify(new CompetitionCancelledOrganizerNotification($competition, $this->cancellationPenalty));
        }


        return [
            'ok'  => true,
            'msg' => 'مسابقه لغو شد',
        ];
    }

    private function changeCompetitionToCansel(Competition $competition)
    {
        $competition->setCansel();
    }




    public function invokeCancelCompetition(Competition $competition, bool $calcPenalty)
    {
        if ($competition->is_team || Competition::whereKey($competition->id)->where('is_team', 1)->exists()) {
            return false;
        }
        try {
            return DB::transaction(function () use ($competition, $calcPenalty) {
                $this->refundParticipantsRegistration($competition);

                $this->refundAwardsFrozen($competition);

                if ($calcPenalty) {
                    $this->cancellationPenalty = $this->cancelWithPenaltyProcess($competition);
                }

                return true; // بازگرداندن true در صورت موفقیت
            });
        } catch (\Exception $e) {
            // مدیریت خطا
            report($e);

            return false; // بازگرداندن false در صورت بروز خطا
        }
    }



    public function refundParticipantsRegistration(Competition $competition)
    {
        $refunds = app(OrderRefundService::class);

        // pending and failed orders were never paid (their wallet part is returned by the gateway callback)
        $orders = $competition->orders()
            ->where('status', PaymentStatuses::CONFIRMED->value)
            ->lockForUpdate()
            ->get();

        foreach ($orders as $order) {
            $refunds->refund($order, 'بازگشت وجه ثبت ‌نام مسابقه بخاطر کنسل شدن مسابقه');
        }

        // every ticket was refunded, so nothing stays held for the organizer
        if ($creator = $competition->creator()) {
            $creator->frozenAssets()
                ->where('type', FrozenAssetTypes::AS_ENTER)
                ->where('competition_id', $competition->id)
                ->delete();
        }
    }

    public function refundAwardsFrozen(Competition $competition)
    {
        /** @var User $creator */
        $creator = $competition->creator();

        $frozenAssets = $creator->frozenAssets()
            ->where('competition_id', '=', $competition->id)
            ->where('type', '=', "as_award")
            ->where('status', '=', 1)->get();

        //back  award
        if (!$frozenAssets->isEmpty()) {

            $frozenAssets = $frozenAssets->first();
            $amount = $frozenAssets->amount;
            $creator->wallet += $amount;
            $creator->save();

            WalletTransaction::create([
                'data' => json_encode(["walletBalance"=>$creator->wallet]),
                'user_id' => $creator->id,
                'amount' => $amount,
                'description' => 'بازگشت وجه بلاک شده جوایز مسابقه بخاطر کنسل شدن مسابقه',
                'type' => WalletTransaction::CREDIT, // افزودن به کیف پول
                'transactionable_id' => $competition->id,
                'transactionable_type' => morphName($competition),
            ]);

            $frozenAssets->delete();
        }
    }



    /** online competitions have no cancellation fee: the whole blocked amount goes back to the organizer */
    private function cancelWithPenaltyProcess(Competition $competition): int
    {
        $cancellationPrice = 0;
        if (!$competition->is_online) {
            $countOfParticipants = $competition->filledCapacity();
            $cancellationPrice   = (int) $this->calcCancellationFee($countOfParticipants, $competition->entry_price, $this->getCancellationSiteCommission());
        }
        $this->refundCancellationFrozenAssets($competition, $cancellationPrice);

        return $cancellationPrice;
    }


    public function refundCancellationFrozenAssets(Competition $competition, int $cancellationPrice = 0)
    {
        $creator = $competition->creator();

        $freezeCancellation = $creator->frozenAssets()->firstWhere([
            'type'           => FrozenAssetTypes::CANCELLATION_PRICE,
            'status'         => 1,
            'competition_id' => $competition->id,
        ]);

        if (is_null($freezeCancellation) || ($freezeCancellation->amount ?? 0) <= 0) {
            //throw  new \Exception("خطا در لغو  مسابقه");
        } else {

            /** @var User $creator */

            $mustWithdrawPrice = $freezeCancellation->amount - $cancellationPrice;
            if ($mustWithdrawPrice > 0) {
                $creator->wallet += $mustWithdrawPrice;
                $creator->save();

                WalletTransaction::create([
                    'data' => json_encode(["walletBalance"=>$creator->wallet]),
                    'user_id' => $creator->id,
                    'amount' => $mustWithdrawPrice,
                    'description' => $cancellationPrice > 0
                        ? 'بازگشت وجه بلاک شده پس از کسر کمسیون لغو مسابقه بخاطر کنسل شدن مسابقه'
                        : 'بازگشت وجه بلاک شده کمسیون لغو بخاطر کنسل شدن مسابقه',
                    'type' => WalletTransaction::CREDIT, // افزودن به کیف پول
                    'transactionable_id' => $competition->id,
                    'transactionable_type' => morphName($competition),
                ]);
            }

            if ($cancellationPrice > 0) {
                $this->incomeService->setIncomeFromCommissionOFCancellation($competition, $cancellationPrice);
            }

        }

        $creator->frozenAssets()
            ->where('type', FrozenAssetTypes::CANCELLATION_PRICE)
            ->where('status', 1)
            ->where('competition_id', $competition->id)
            ->delete();


    }
}

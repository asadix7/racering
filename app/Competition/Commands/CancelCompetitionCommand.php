<?php

namespace App\Competition\Commands;

use App\Competition\Interfaces\Command;
use App\Competition\Traits\CancellationAssets;
use App\Enums\FrozenAssetTypes;
use App\Models\Competition\Competition;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\IncomeService;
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
        $this->user = Auth()->user();

        if (!$competition->canCancelAction()) {
            throw  new \Exception("مسابقه قبلا لغو شده یا مجوز انجام این کار را  ندارید ");
        }


        $dependenciesProcessResult = $this->invokeCancelCompetition($competition, true);
        if ($dependenciesProcessResult) {
            $this->changeCompetitionToCansel($competition);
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
        try {
            return DB::transaction(function () use ($competition, $calcPenalty) {
                if ($competition->isHaveParticipant()) {
                    $this->refundParticipantsRegistration($competition);
                }

                $this->refundAwardsFrozen($competition);

                if ($calcPenalty) {
                    if (!$competition->is_online) {
                        $this->cancelWithPenaltyProcess($competition);
                    }
                }

                return true; // بازگرداندن true در صورت موفقیت
            });
        } catch (\Exception $e) {
            // مدیریت خطا
            return false; // بازگرداندن false در صورت بروز خطا
        }
    }



    public function refundParticipantsRegistration(Competition $competition)
    {
        $orders = $competition->orders()->where('payed', '>', 0)
            ->where('status', '<', 3)
            ->get();

        if (!$orders->isEmpty()) {
            foreach ($orders as $order) {
                $user        = $order->user(); // کاربر مرتبط با سفارش
                $payedAmount = $order->payed; // مبلغ پرداختی در این سفارش

                $user->wallet += $payedAmount;
                $user->save();

                WalletTransaction::create([
                    'data' => json_encode(["walletBalance"=>$user->wallet]),
                    'user_id' => $user->id,
                    'amount' => $payedAmount,
                    'description' => 'بازگشت وجه ثبت ‌نام مسابقه بخاطر کنسل شدن مسابقه',
                    'type' => WalletTransaction::CREDIT, // افزودن به کیف پول
                    'transactionable_id' => $order->id,
                    'transactionable_type' => morphName($order),
                ]);

                $order->status = 3;
                $order->save();
            }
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



    private function cancelWithPenaltyProcess(Competition $competition)
    {
        $countOfParticipants = $competition->filledCapacity();
        $cancellationPrice   = $this->calcCancellationFee($countOfParticipants, $competition->entry_price, $this->getCancellationSiteCommission());
        $this->refundCancellationFrozenAssets($competition, $cancellationPrice);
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
            $creator->wallet += $mustWithdrawPrice;
            $creator->save();

            WalletTransaction::create([
                'data' => json_encode(["walletBalance"=>$creator->wallet]),
                'user_id' => $creator->id,
                'amount' => $mustWithdrawPrice,
                'description' => 'بازگشت وجه بلاک شده پس از کسر کمسیون لغو مسابقه بخاطر کنسل شدن مسابقه',
                'type' => WalletTransaction::CREDIT, // افزودن به کیف پول
                'transactionable_id' => $competition->id,
                'transactionable_type' => morphName($competition),
            ]);


            $this->incomeService->setIncomeFromCommissionOFCancellation($competition, $cancellationPrice);

        }

        $creator->frozenAssets()
            ->where('type', FrozenAssetTypes::CANCELLATION_PRICE)
            ->where('status', 1)
            ->where('competition_id', $competition->id)
            ->delete();


    }
}

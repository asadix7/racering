<?php

namespace App\Competition\Traits;

use App\Enums\FrozenAssetTypes;
use App\Models\Competition\Competition;
use App\Models\User;
use App\Models\WalletTransaction;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Trait CompetitionDependencyGetters.
 *
 * Provides methods for adding various attributes such as awards, retry chances, location,
 * restrictions, and platforms to a Competition object. It leverages the services
 * defined in the CompetitionDependencies container for these operations.
 */
trait CompetitionDependencyGetters {

    protected function addAwardsToCompetition($Competition, $awards)
    {
        $this->dependencies->getAwardsManager()->addAwardsToCompetition($Competition, $awards);
    }

    protected function addRetryChancesToCompetition($Competition, $data)
    {
        $retryChancesData = $this->fetchRetryChancesRequest($data);
        if ($retryChancesData)
        {
            $this->dependencies->getRetryChancesManager()->addRetryChancesToCompetition($Competition, $retryChancesData);
        }
    }

    protected function addLocationToCompetition($Competition, $data)
    {
        $this->dependencies->getLocationManager()->addLocationToCompetition($Competition, $data);
    }

    protected function addRestrictionsToCompetition($Competition, $data)
    {
        $this->dependencies->getRestrictionsManager()->addRestrictionsToCompetition($Competition, $data);
    }

    protected function decreaseAndFreezePrize($Competition, $data, User $creator)
    {
        $totalAwards = $this->fetchStoreRequestTotalAwards($this->fetchAwardsFromRequest($data));
        if ($totalAwards > 0)
        {
            $this->dependencies->getAwardsManager()->decreaseAndFreezePrize($Competition, $totalAwards, $creator);
        }
    }

    protected function addPlatformsToCompetition($Competition, $data): void
    {
        $this->dependencies->getPlatformManager()->addPlatformsToCompetition($Competition, $data);
    }


    protected function decreaseSiteCommission(Competition $competition)
    {
        $creator = $this->createdCompetition->creator();
        $capacity = $competition->getCapacity();

        $SiteCommission = $this->dependencies->getVIPFeatures()->getCompetitionFeatures()->getCommission();
        $totalCommission = $this->calcSiteCommission($capacity, $SiteCommission);
        $amountShouldWithdraw = 0;

        $oldFeeForSiteCommission = $competition->getOldFeeForSiteCommission();
        if ($oldFeeForSiteCommission != $totalCommission)
        {
            $amountShouldWithdraw = $oldFeeForSiteCommission;
        }

        if ($amountShouldWithdraw > 0)
        {
            $creator->wallet += $amountShouldWithdraw;
            WalletTransaction::create([
                'data' => json_encode(["walletBalance" => $creator->wallet]),
                'user_id' => $creator->id,
                'amount' => $amountShouldWithdraw,
                'description' => '  بازگشت کسرکمیسیون سایت  برای ایجاد مسابقه ',
                'type' => WalletTransaction::CREDIT, // کسر به کیف پول
                'transactionable_id' => $competition->id,
                'transactionable_type' => morphName($competition),
            ]);
        }


        if ($totalCommission > 0)
        {
            DB::beginTransaction();

            try
            {
                $creator->wallet -= $totalCommission;

                WalletTransaction::create([
                    'data' => json_encode(["walletBalance" => $creator->wallet]),
                    'user_id' => $creator->id,
                    'amount' => $totalCommission,
                    'description' => '  کسر  کمیسیون سایت  برای ایجاد مسابقه ',
                    'type' => WalletTransaction::DEBIT, // کسر به کیف پول
                    'transactionable_id' => $competition->id,
                    'transactionable_type' => morphName($competition),
                ]);

                $this->dependencies->getIncomeService()->setIncomeFromCommissionOFCompetition($competition, $totalCommission);

                $creator->save();


                DB::commit();

            } catch (Exception  $e)
            {
                DB::rollBack();

                dd($e->getMessage());
                Log::channel("debug")->error('مشکلی در ایجاد مسابقه برای کسر کمیسیون داریم:', [$e->getMessage()]);
                throw new Exception('مشکلی در ایجاد مسابقه رخ داد');
            }

        }
    }


    protected function siteCommissionProcess(Competition $competition)
    {
        $creator = $competition->creator();
        $capacity = $competition->getCapacity();

        // مقدار فعلی کمیسیون
        $currentCommission = $this->dependencies->getVIPFeatures()->getCompetitionFeatures()->getCommission();
        $totalCommission = $this->calcSiteCommission($capacity, $currentCommission);

        // مقدار قبلی کمیسیون
        $oldFeeForSiteCommission = $competition->getOldFeeForSiteCommission();
        // محاسبه تفاوت کمیسیون
        $commissionDifference = $totalCommission - $oldFeeForSiteCommission;

        DB::beginTransaction();

        try {
            // اگر تفاوت مثبت است، یعنی باید مقدار اضافه شود
            if ($commissionDifference > 0) {
                $creator->wallet -= $commissionDifference;

                WalletTransaction::create([
                    'data' => json_encode(["walletBalance"=>$creator->wallet]),
                    'user_id' => $creator->id,
                    'amount' => $commissionDifference,
                    'description' => 'کسر کمیسیون سایت برای ایجاد یا ویرایش مسابقه',
                    'type' => WalletTransaction::DEBIT,
                    'transactionable_id' => $competition->id,
                    'transactionable_type' => morphName($competition),
                ]);
            }
            // اگر تفاوت منفی است، یعنی باید مبلغ بازگشت داده شود
            elseif ($commissionDifference < 0) {
                $refundAmount = abs($commissionDifference); // تبدیل به مقدار مثبت
                $creator->wallet += $refundAmount;

                WalletTransaction::create([
                    'data' => json_encode(["walletBalance"=>$creator->wallet]),
                    'user_id' => $creator->id,
                    'amount' => $refundAmount,
                    'description' => 'بازگشت مبلغ کسر اضافی کمیسیون سایت',
                    'type' => WalletTransaction::CREDIT,
                    'transactionable_id' => $competition->id,
                    'transactionable_type' => morphName($competition),
                ]);
            }

            // ثبت کمیسیون جدید به عنوان درآمد سایت
            $this->dependencies->getIncomeService()->setIncomeFromCommissionOFCompetition($competition, $totalCommission);

            // ذخیره تغییرات کاربر
            $creator->save();

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();

            Log::channel("debug")->error('مشکلی در مدیریت کمیسیون سایت:', [$e->getMessage()]);
            throw new Exception('مشکلی در مدیریت کمیسیون سایت رخ داد');
        }
    }


}

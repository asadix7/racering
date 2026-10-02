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
trait CancekkationAssests
{
    protected function addAwardsToCompetition($Competition, $awards)
    {
        $this->dependencies->getAwardsManager()->addAwardsToCompetition($Competition, $awards);
    }
    protected function addRetryChancesToCompetition($Competition, $data)
    {
        $retryChancesData = $this->fetchRetryChancesRequest($data);
        if ($retryChancesData) {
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
        if ($totalAwards > 0) {
            $this->dependencies->getAwardsManager()->decreaseAndFreezePrize($Competition, $totalAwards, $creator);
        }
    }
    protected function addPlatformsToCompetition($Competition, $data)
    {
        $this->dependencies->getPlatformManager()->addPlatformsToCompetition($Competition, $data);
    }


    public function decreaseAndFreezePriceForCancellation($competition, User $creator)
    {
        $cancellationSiteCommission = $this->getCancellationSiteCommission();
        $entry_price                = $competition->entry_price;
        $capacity                   = $competition->capacity;

        if ($this->mustBlockForCancellation($competition)) {

            $cancellationPrice = $this->calcCancellationFee($capacity, $entry_price, $cancellationSiteCommission);
            //Decrease and Freeze Prize Amount
            $this->fetchAndWithdrawOldFrozenAssetsForCancellation($competition, $creator, $cancellationPrice);

            $this->FrozenAssetsForCancellation($competition, $creator, $cancellationPrice);
        }
    }


    public function mustBlockForCancellation(Competition $competition ){
        $cancellationSiteCommission = $this->getCancellationSiteCommission();
        $entry_price                = $competition->entry_price;
        $capacity                   = $competition->capacity;
       return  $cancellationSiteCommission > 0 && $entry_price > 0 && $capacity > 0 ;
    }

    public function fetchAndWithdrawOldFrozenAssetsForCancellation($competition, $creator, $cancellationPrice)
    {
        $oldFreezeAsset = $this->fetchOldFrozenAssetsForCancellation($competition, $creator);
        if($oldFreezeAsset >0){
            $this->withdrawOldFrozenAssetsForCancellation($competition, $creator, $oldFreezeAsset, $cancellationPrice);
        }
    }

    public function FrozenAssetsForCancellation($competition, $creator, $cancellationPrice){

        $creator->wallet -= $cancellationPrice;
        $creator->save();
        $freezeAsset = $creator->frozenAssets()->create([
            'amount'         => $cancellationPrice,
            'type'           => FrozenAssetTypes::CANCELLATION_PRICE,
            'status'         => 1,
            'competition_id' => $competition->id,
        ]);

        WalletTransaction::create([
            'user_id' => $creator->id,
            'amount' => $cancellationPrice,
            'description' => ' بلاک شدن کمسیون لغو مسابقه',
            'type' => WalletTransaction::DEBIT, // برداشت از کیف پول
            'transactionable_id' => $competition->id,
            'transactionable_type' => morphName($competition),
        ]);

        if (!$freezeAsset) {
            throw new Exception('مشکلی در ایجاد مسابقه رخ داد');
        }

    }


    public function  fetchOldFrozenAssetsForCancellation(Competition $competition,User $user): float
    {

        $freezeAssetOlds =    $competition->fetchOldFrozenAssetsForCancellation($competition->id);
        $oldFreezeAsset =0;
        if (!is_null($freezeAssetOlds)) {
            $oldFreezeAsset = $freezeAssetOlds->amount;
        }
        return $oldFreezeAsset;
    }


    public function withdrawOldFrozenAssetsForCancellation($competition, $user, $oldFreezeAsset)
    {
        $user->frozenAssets()->delete([
            'type'           => FrozenAssetTypes::CANCELLATION_PRICE,
            'status'         => 1,
            'competition_id' => $competition->id,
        ]);

        $user->wallet += $oldFreezeAsset;
        $user->save();

        WalletTransaction::create([
            'user_id' => $user->id,
            'amount' => $oldFreezeAsset,
            'description' => 'بازگشت وجه بلاک شده پس از کسر کمسیون لغو مسابقه',
            'type' => WalletTransaction::CREDIT, // افزودن به کیف پول
            'transactionable_id' => $competition->id,
            'transactionable_type' => morphName($competition),
        ]);
    }


    protected function decreaseSiteCommission(Competition $competition)
    {
        $creator = $this->createdCompetition->creator();
        $capacity  = $competition->getCapacity();

        $SiteCommission = $this->dependencies->getVIPFeatures()->getCompetitionFeatures()->getCommission();
        $totalCommission = $this->calcSiteCommission($capacity, $SiteCommission);
        $amountShouldWithdraw = 0;

        $oldFeeForSiteCommission = $competition->getOldFeeForSiteCommission();
        if($oldFeeForSiteCommission != $totalCommission){
            $amountShouldWithdraw =$oldFeeForSiteCommission ;
        }
        if($amountShouldWithdraw >0 ){
            $creator->wallet += $amountShouldWithdraw;
            WalletTransaction::create([
                'user_id' => $creator->id,
                'amount' => $amountShouldWithdraw,
                'description' => '  بازگشت کسرکمیسیون سایت  برای ایجاد مسابقه ',
                'type' => WalletTransaction::CREDIT, // کسر به کیف پول
                'transactionable_id' => $competition->id,
                'transactionable_type' => morphName($competition),
            ]);
        }


        if ($totalCommission > 0) {
            DB::beginTransaction();

            try {
                $creator->wallet -= $totalCommission;

                WalletTransaction::create([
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

            }catch (Exception  $e){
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

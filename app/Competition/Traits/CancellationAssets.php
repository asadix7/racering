<?php

namespace App\Competition\Traits;

use App\Enums\FrozenAssetTypes;
use App\Models\Competition\Competition;
use App\Models\Options;
use App\Models\User;
use App\Models\WalletTransaction;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


trait CancellationAssets
{

    public function getCancellationSiteCommission()
    {
        return  (Options::firstWhere('key', 'cansel_site_porsant')->value ?? 0);
    }

    public function calcCancellationFee($capacity, $entry_price, $cancellationSiteCommission)
    {

        $totalEntry_price = $entry_price * $capacity;
        return   ($totalEntry_price * $cancellationSiteCommission) / 100;
    }

    public function decreaseAndFreezePriceForCancellation(Competition $competition, User $creator, $cancellationSiteCommission)
    {
        $entry_price                = (int)$competition->entry_price;
        $capacity                   = (int)$competition->capacity;



        $cancellationPrice = $this->calcCancellationFee($capacity, $entry_price, $cancellationSiteCommission);

        //Decrease and Freeze Prize Amount
        // an unchanged fee stays blocked as it is, so no refund/block rows are added on every save
        if($cancellationPrice >0 && $creator->fetchOldFrozenAssetsForCancellation($competition->id) != $cancellationPrice){
            $this->fetchAndWithdrawOldFrozenAssetsForCancellation($competition, $creator, $cancellationPrice);
            $this->FrozenAssetsForCancellation($competition, $creator, $cancellationPrice);

        }
    }

    public function fetchAndWithdrawOldFrozenAssetsForCancellation($competition, User $creator, $cancellationPrice)
    {

        $oldFreezeAsset = $creator->fetchOldFrozenAssetsForCancellation($competition->id);
        if($oldFreezeAsset >0){
            $this->withdrawOldFrozenAssetsForCancellation($competition, $creator, $oldFreezeAsset);
        }
    }

    public function withdrawOldFrozenAssetsForCancellation($competition, $creator, $oldFreezeAsset)
    {
        $creator->frozenAssets()
            ->where('type', FrozenAssetTypes::CANCELLATION_PRICE)
            ->where('status', 1)
            ->where('competition_id', $competition->id)
            ->delete();

        $creator->wallet += $oldFreezeAsset;
        $creator->save();

        WalletTransaction::create([
            'user_id' => $creator->id,
            'data' => json_encode(["walletBalance"=>$creator->wallet]),
            'amount' => $oldFreezeAsset,
            'description' => 'بازگشت وجه بلاک شده برای کمسیون لغو مسابقه',
            'type' => WalletTransaction::CREDIT, // افزودن به کیف پول
            'transactionable_id' => $competition->id,
            'transactionable_type' => morphName($competition),
        ]);
    }
    public function withdrawOldFrozenAssetsForEntrance($competition, $creator, $oldFreezeAsset)
    {
        $creator->frozenAssets()
            ->where('type', FrozenAssetTypes::AS_ENTER)
            ->where('status', 1)
            ->where('competition_id', $competition->id)
            ->delete();

        $creator->wallet += $oldFreezeAsset;
        $creator->save();

        WalletTransaction::create([
            'user_id' => $creator->id,
            'data' => json_encode(["walletBalance"=>$creator->wallet]),
            'amount' => $oldFreezeAsset,
            'description' => 'واریز درآمد ورودی مسابقه',
            'type' => WalletTransaction::CREDIT, // افزودن به کیف پول
            'transactionable_id' => $competition->id,
            'transactionable_type' => morphName($competition),
        ]);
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
            'data' => json_encode(["walletBalance"=>$creator->wallet]),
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
    /** Drops the entrance money held for the organizer when (part of) a ticket is refunded. */
    public function releaseEntranceFreeze($competition, User $creator, int $amount): void
    {
        $assets = $creator->frozenAssets()
            ->where('type', FrozenAssetTypes::AS_ENTER)
            ->where('status', 1)
            ->where('competition_id', $competition->id)
            ->orderByDesc('id')
            ->lockForUpdate()
            ->get();

        foreach ($assets as $asset) {
            if ($amount <= 0) {
                return;
            }

            if ($asset->amount <= $amount) {
                $amount -= $asset->amount;
                $asset->delete();
            } else {
                $asset->amount -= $amount;
                $asset->save();
                return;
            }
        }
    }

    public function FrozenAssetsForEntrance($competition, $creator, $price){

        $freezeAsset = $creator->frozenAssets()->create([
            'amount'         => $price,
            'type'           => FrozenAssetTypes::AS_ENTER,
            'status'         => 1,
            'competition_id' => $competition->id,
        ]);
        return $freezeAsset;
    }



}

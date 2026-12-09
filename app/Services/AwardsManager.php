<?php

namespace App\Services;

use App\Enums\FrozenAssetTypes;
use App\Models\Competition\Competition;
use App\Models\User;
use App\Models\WalletTransaction;
use Exception;
use Illuminate\Support\Collection;

class AwardsManager
{
    public function addAwardsToCompetition(Competition $competition, $awards)
    {
        if ($awards->count() > 0) {
            $competition->meta()->updateOrCreate(
                ['key' => 'Prizes'],
                [
                    'value' => $awards->filter(function ($price) {
                        return $price > 0;
                    })->values()->map(function ($price, $id) {
                        return [
                            'name'   => 'جایزه نفر ' . number2string($id + 1),
                            'amount' => (int) $price,
                        ];
                    })->toJson(),
                ]
            );
        }
    }

    public function decreaseAndFreezePrize(Competition $competition, $totalAwards, User $user)
    {
        //Decrease and Freeze Prize Amount
        $oldFreezeAsset = $this->fetchOldFreezePrizeForAwards($user , $competition) ;

        // saving the settings with unchanged prizes must not add refund/block rows to the wallet report
        if ($oldFreezeAsset == $totalAwards) {
            return;
        }

        if ($oldFreezeAsset > 0 ) {
            $this->withdrawFreezePrizeForAwards($user , $oldFreezeAsset , $competition );
        }


        $freezeAsset = $user->frozenAssets()->create([
            'amount'         => $totalAwards,
            'type'           => FrozenAssetTypes::AS_AWARD,
            'status'         => 1,
            'competition_id' => $competition->id,
        ]);

        $user->wallet -= $totalAwards;
        $user->save();

        WalletTransaction::create([
            'data' => json_encode(["walletBalance"=>$user->wallet]),
            'user_id' => $user->id,
            'amount' => $totalAwards,
            'description' => '  بلاک شدن  جوایز بخاطر تغییر جوایز مسابقه ',
            'type' => WalletTransaction::DEBIT, // کسر به کیف پول
            'transactionable_id' => $competition->id,
            'transactionable_type' => morphName($competition),
        ]);

        if (!$freezeAsset) {
            throw new Exception('مشکلی در ایجاد مسابقه رخ داد');
        }
    }

    public function fetchAwardsFromRequest(array $data)
    {
        return collect($data['awards'] ?? [])->reject(function ($award) {
            return is_null($award);
        });
    }

    public function calcTotalAwardsPriceFromRequest(Collection $awards)
    {
        return $awards->reduce(function ($carry, $price) {
            return $carry + $price;
        }, 0);
    }

    public function fetchOldFreezePrizeForAwards(User $creator, Competition $competition) : float
    {
        return $creator->fetchOldFreezePrizeForAwards( $competition->id);
    }

    public function withdrawFreezePrizeForAwards(User $user, float $oldFreezeAsset, Competition $competition)
    {

        $user->frozenAssets()
            ->where('type', FrozenAssetTypes::AS_AWARD)
            ->where('status', 1)
            ->where('competition_id', $competition->id)
            ->delete();


        $user->wallet += $oldFreezeAsset;
        $user->save();


        WalletTransaction::create([
            'data' => json_encode(["walletBalance"=>$user->wallet]),
            'user_id' => $user->id,
            'amount' => $oldFreezeAsset,
            'description' => ' بازگشت وجه بلاک شده جوایز بخاطر تغییر جوایز مسابقه ',
            'type' => WalletTransaction::CREDIT,
            'transactionable_id' => $competition->id,
            'transactionable_type' => morphName($competition),
        ]);


    }


}

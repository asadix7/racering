<?php

namespace App\Traits;

use App\Enums\SiteEarnTypesEnum;
use App\Models\User;
use App\Models\WalletTransaction;
use Exception;
use Illuminate\Support\Facades\Log;

trait NotifiableSmsTrait
{
    protected User  $senderData;
    protected User  $receiverData;
    protected int  $receiverNumber;


    /**
     * @return User
     */
    public function getSenderData(): User
    {
        return $this->senderData;
    }

    /**
     * @param  User  $senderData
     */
    public function setSenderData(User $senderData): void
    {
        $this->senderData = $senderData;
    }

    /**
     * @return User
     */
    public function getReceiverData(): User
    {
        return $this->receiverData;
    }

    /**
     * @param  User  $receiverData
     */
    public function setReceiverData(User $receiverData): void
    {
        $this->receiverData = $receiverData;
    }

    /**
     * @return int
     */
    public function getReceiverNumber(): int
    {
        return $this->receiverNumber = $this->receiverData->phone ?? "09120679680";
    }


    public function checkSenderHaveBalanceWallet()
    {
        if ($this->senderData->wallet <= 0) {
            Log::channel('debug')->error('Send SMS :', "درخواست ثبت شد.ولی شارژ کیف پول شما برای ارسال پیامک کافی نیست");

            throw  new Exception("درخواست ثبت شد.ولی شارژ کیف پول شما برای ارسال پیامک کافی نیست");
        }
    }


    /**
     * بررسی می‌کند که آیا ارسال کننده اجازه ارسال پیامک را دارد.
     *
     * @return bool
     */
    public function senderAllowsSms()
    {
        return $this->competition->isSmsNotificationActive();
    }

    /**
     * بررسی می‌کند که آیا کاربر مایل به دریافت پیامک است.
     *
     * @param  mixed  $notifiable
     * @return bool
     */
    protected function isAllowedToReceiveSms(User $user)
    {
        return  $user->receiveSms();
    }

    public function AfterSendMessageProcess(float $messageCost)
    {

        $this->deductCostFromUserWallet($messageCost);
    }

    protected function deductCostFromUserWallet($messageCost)
    {

        // کم کردن هزینه از کیف پول کاربر
        $this->senderData->wallet -= $messageCost;
        $this->senderData->save();

        /** @var WalletTransaction $walletTransaction */
        $walletTransaction =  WalletTransaction::query()->create([
            'user_id' => $this->senderData->id,
            'amount' => $messageCost,
            'description' => 'کسر هزینه ارسال پیامک',
            'type' => WalletTransaction::DEBIT,
            'transactionable_id' => 0,
            'transactionable_type' => $this->getMorphClass(),
        ]);


        // ایجاد رکورد در جدول site_earn_log
        $walletTransaction->siteEarn()->create([
            'amount' => $messageCost,
            'type' => SiteEarnTypesEnum::SMS->value,
        ]);

    }





    public function getMorphClass()
    {
        return self::class;
    }


    public function getPattern($changes)
    {
        $fieldNeedSms = [
            'rules'               => "fq4czrdvemyli1h",
            'Prizes'              => "ly1avf9h00276dw", // جایزه تورنومنت
            'withdrawCompetition' => "3d12hu947xedhov",
            'setResult'           => "eou3d1rmujep9bq",
            'matchTime'           => "i0ke9mc9f91aiwr",
            'announcement'        => "u5tl60biehrqdn5",
            'NewTicketAnnouncement'        => "j919iabkr4xg6ad",
            'NewtTicketMessageAnnouncement'        => "cj30t6difxznne8",
            'TicketStatusChangedAnnouncement'        => "br93fyxk508desp",
            'WithdrawRequestUser'        => "mwpkegabnq0g6k0",
            'WithdrawRequestAdmin'        => "2ngwyprmhbbxogi",
            'WithdrawSuccess'        => "75ijxdjxlyth649",
            'WithdrawFailed'        => "rnpys0fll3du40w",
            'IdentifyRequest'        => "fr46ativ8htc1se",
            'IdentifyRequestAccepted'        => "xnzy7cz0596ddf4",
            'register'            => "ibjvi05imdih9ch",
            'StartGame'           => "qv7juvsbgvbimc6",
        ];
        return $fieldNeedSms[$changes] ?? false;
    }
}

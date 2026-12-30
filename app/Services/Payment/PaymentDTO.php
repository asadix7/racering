<?php

namespace App\Services\Payment;

use App\Models\Competition\Competition;
use App\Models\FrozenAssets;
use App\Models\Order;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Order\OrderService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentDTO
{
    const IS_ORDER = 0 ;
    const IS_FROZEN = 1;
    const IS_WALLET = 2;

    public ?array $giftCounterpart = null;
    public $id;
    public $title;
    public $type;
    public $createdAt;
    public $payedAt;
    public $status;
    public $amount;
    public $payment_id;
    public $completeOrderUrl;
    protected $orderService;

    public function __construct( $financial , OrderService $orderService)
    {
     //   $financialable = $financial->financialable ;
        $this->orderService = $orderService ;


        $this->SetData($financial);
    }
    private function SetData( $financialable)
    {
        $this->id = $financialable->id ?? 0;
        $this->amount = $financialable->amount() ;

        $this->title = $this->generateTitle($financialable);
        $this->titleLink =$this->generateTitleLink($financialable);
        $this->type = $this->getTypeOfFinancial($financialable);

        $this->color    = $this->generateColorStatus($financialable);


        $this->discount = $this->generateDiscountData($financialable);

        $this->createdAt = $this->generateCreateTime($financialable);
        $this->payedAt =  $this->generatePayedAtTime($financialable);

        $this->user_id = $financialable->user_id ?? 0;

        $this->payment_id = $this->getPaymentId($financialable);

        $this->walletBalance = $this->getWalletBalance($financialable);


    }

    private function generateTitle(FinancialableInterface $financialable)
    {
        return $financialable->generateTitleForPaymentList();
    }
    private function generateTitleLink(FinancialableInterface $financialable)
    {
        return $financialable->generateTitleLinkForPaymentList();
    }

    private function getTypeOfFinancial( FinancialableInterface $financialable){
        return $financialable->getFinancialableType();
    }
    private function getPaymentId( FinancialableInterface $financialable){
        return $financialable->getPaymentId();
    }
    private function generatePayedAtTime( FinancialableInterface $financialable){
        return $financialable->getPayedAtTime();
    }

    private function generateColorStatus( FinancialableInterface $financialable){
        return $financialable->getColorStatus();
    }

    private function generateDiscountData( FinancialableInterface $financialable){
        if( $financialable instanceof Order){
            return  $this->orderService->getOrderDiscount($financialable);
        }
        if( $financialable instanceof FrozenAssets){
            $resultAction = $financialable->meta()->firstWhere(['key' => 'result'])->value ?? '';
            if ($resultAction) {
                return json_decode($resultAction);
            }
        }

        return  "";
    }


    private function getWalletBalance( FinancialableInterface $financialable){

        if( $financialable instanceof WalletTransaction){
            return number_format((int)$financialable->getWalletBalanceLog($financialable));
        }

        return  "";
    }

    private function generateCreateTime( FinancialableInterface $financialable){
        return $financialable->getCreateTime();

    }






}
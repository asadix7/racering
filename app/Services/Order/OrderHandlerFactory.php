<?php

namespace App\Services\Order;

use Exception;

class OrderHandlerFactory
{
    public static function createHandler(int $payFor): OrderHandlerInterface
    {
        switch ($payFor) {
            case OrderService::INCREASE_WALLET:
                return  app()->make(IncreaseWalletHandler::class);
            case OrderService::BUY_COMPETITION_TICKET:
                return  app()->make(BuyCompetitionTicketHandler::class);
            case OrderService::ACTIVE_PRO_ACCOUNT:
                return  app()->make(ActivateProAccountHandler::class);
                default:
                throw new Exception('نوع عملیات نامعتبر است');
        }
    }

}
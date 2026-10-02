<?php

namespace App\Services\Payment;

use App\Models\User;
use App\Services\Order\OrderService;
use Illuminate\Http\Request;
use Shetabit\Multipay\Invoice;

abstract  class BasePaymentStrategy
{
    protected OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    protected function createOrder(Request $request, User $user, $orderable, string $driver, float|int $mustPaid)
    {
        $orderData = $this->orderService->createOrderData($request, $orderable, $driver, $mustPaid);
        return $this->orderService->createOrder($user, $orderData);
    }

    protected function createInvoice(float|int $mustPaid): Invoice
    {
        $invoice = new Invoice();
        $invoice->amount(priceCurrencyCorrection($mustPaid, $this->defaultDriver));
        return  $invoice;
    }


}
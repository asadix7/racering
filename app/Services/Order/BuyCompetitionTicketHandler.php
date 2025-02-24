<?php

namespace App\Services\Order;

use App\Models\User;
use App\Services\Payment\PaymentService;
use Illuminate\Http\Request;

class BuyCompetitionTicketHandler implements OrderHandlerInterface
{

    public function __construct(
        protected PaymentService $paymentService ,
    )
    {
    }
    public function handle(Request $request, User $user)
    {
        $mustPaid =  $request->get('amount');

        $paymentStrategy = $this->paymentService->getPaymentStrategy($request);

        return $this->paymentService->pay($paymentStrategy, $request, $user);

    }


}
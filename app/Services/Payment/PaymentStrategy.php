<?php

namespace App\Services\Payment;

use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Shetabit\Multipay\RedirectionForm;

interface PaymentStrategy
{
    public function pay(Request $request, User $user):  array | RedirectionForm ;

}
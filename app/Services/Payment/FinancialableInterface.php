<?php

namespace App\Services\Payment;

use App\Models\User;
use Illuminate\Http\Request;
use Shetabit\Multipay\RedirectionForm;

interface FinancialableInterface
{
    public function getFinancialableType(): string;

    public function getPaymentId();

    public function getPayedAtTime();

    public function getColorStatus();
    public function generateTitleForPaymentList( );

    public function generateTitleLinkForPaymentList();

    public function getCreateTime();


}
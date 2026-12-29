<?php

namespace App\Services\Payment;

use App\Models\Competition\Competition;
use App\Models\Order;
use Carbon\Carbon;

/**
 * Legacy order-derived history, used only where the journal lacks the original event.
 */
class GiftTransactionEntry implements FinancialableInterface
{
    public int $id;
    public int $user_id;

    public function __construct(private Order $order, private bool $isRefund, private ?int $historicalAmount = null)
    {
        $this->id      = (int) $order->id;
        $this->user_id = (int) $order->user_id;
    }

    public function occurredAt(): Carbon
    {
        return Carbon::parse($this->isRefund ? $this->order->updated_at : $this->order->created_at);
    }

    public function amount(): string
    {
        return number_format($this->historicalAmount ?? (int) $this->order->gift_withdraw);
    }

    public function getFinancialableType(): string
    {
        return 'کیف پول هدیه';
    }

    public function getPaymentId()
    {
        return '-';
    }

    public function getPayedAtTime()
    {
        return PdateFormat($this->occurredAt(), 'Y.n.j H:i:s');
    }

    public function getColorStatus()
    {
        return $this->isRefund ? 'green' : 'read';
    }

    public function generateTitleForPaymentList()
    {
        return $this->isRefund ? 'بازگشت هدیه بابت انصراف از مسابقه' : 'خرید بلیط با کیف پول هدیه';
    }

    public function generateTitleLinkForPaymentList()
    {
        $competition = $this->order->payed_for === 'Competitions' ? Competition::find($this->order->payed_for_id) : null;

        return $competition ? 'مسابقه ' . $competition->displayNameWithLink() : ' تراکنش شماره ' . $this->order->id;
    }

    public function getCreateTime()
    {
        return PdateFormat($this->occurredAt(), 'Y/n/j-H:i:s');
    }
}

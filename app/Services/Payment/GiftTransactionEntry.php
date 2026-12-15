<?php

namespace App\Services\Payment;

use App\Models\Competition\Competition;
use App\Models\Order;
use Carbon\Carbon;

/**
 * One line of the gift wallet history. The gift wallet keeps no ledger of its own, so lines are
 * derived from orders: the gift part paid for a ticket (spend) and, once the order is refunded,
 * the same amount returning to the gift wallet (refund).
 */
class GiftTransactionEntry implements FinancialableInterface
{
    public int $id;
    public int $user_id;

    public function __construct(private Order $order, private bool $isRefund)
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
        return number_format((int) $this->order->gift_withdraw);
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

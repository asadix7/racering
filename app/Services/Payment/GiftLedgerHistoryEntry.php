<?php

namespace App\Services\Payment;

use Carbon\Carbon;

final class GiftLedgerHistoryEntry implements FinancialableInterface
{
    public int $id;
    public int $user_id;

    public function __construct(private object $entry)
    {
        $this->id = (int) $entry->id;
        $this->user_id = (int) $entry->user_id;
        // Keep the existing order identifier for order-related rows.
        if (preg_match('/\Aorder:([0-9]+)\z/', $entry->reference, $matches)) {
            $this->id = (int) $matches[1];
        }
    }

    public function counterpartId(): ?int
    {
        $prefix = match ($this->entry->kind) {
            'transfer_received' => 'sender:',
            'transfer_sent' => 'receiver:',
            default => null,
        };
        return $prefix !== null && preg_match('/\A'. $prefix .'([1-9][0-9]*)\z/', $this->entry->reference, $matches)
            && filter_var($matches[1], FILTER_VALIDATE_INT) !== false ? (int) $matches[1] : null;
    }

    public function counterpartRole(): ?string
    {
        return match ($this->entry->kind) {
            'transfer_received' => 'sender',
            'transfer_sent' => 'receiver',
            default => null,
        };
    }

    public function occurredAt(): Carbon
    {
        return Carbon::parse($this->entry->created_at);
    }

    public function amount(): string
    {
        return number_format(abs((int) $this->entry->delta));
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
        return (int) $this->entry->delta > 0 ? 'green' : 'read';
    }

    public function generateTitleForPaymentList()
    {
        return match ($this->entry->kind) {
            'admin_credit' => 'افزایش هدیه توسط مدیریت',
            'admin_debit' => 'کاهش هدیه توسط مدیریت',
            'transfer_received' => 'دریافت هدیه',
            'transfer_sent' => 'ارسال هدیه',
            'ticket_spend' => 'خرید بلیط با کیف پول هدیه',
            'ticket_refund' => 'بازگشت هدیه بابت انصراف از مسابقه',
            'failed_refund' => 'بازگشت هدیه بابت پرداخت ناموفق',
            default => 'تراکنش کیف پول هدیه',
        };
    }

    public function generateTitleLinkForPaymentList()
    {
        // No user-provided reference or HTML is returned.
        return 'تراکنش شماره '.(int) $this->entry->id;
    }

    public function getCreateTime()
    {
        return PdateFormat($this->occurredAt(), 'Y/n/j-H:i:s');
    }
}

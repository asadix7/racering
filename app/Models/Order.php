<?php

namespace App\Models;

use App\Enums\PaymentStatuses;
use App\Models\Competition\Competition;
use App\Services\Payment\FinancialableInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Optional;

class Order extends Model implements FinancialableInterface
{
    use HasFactory;
    public  const IS_ORDER_label = "بانک";


    protected $table    = 'orders';
    protected $fillable = [
        'id',
        'payment_id',
        'gift_withdraw',
        'user_id',
        'payed_for',
        'payed_for_id',
        'discount_type',
        'discount',
        'real_amount',
        'payed',
        'driver',
        'status',
        'invoice_details',
        'transaction_id',
        'transaction_result',
        'created_at',
        'updated_at',
        'isPro',
        'wallet_used',
    ];


    /** Price of the purchase after discount, without the gateway fee, whatever sources paid it. */
    public function netAmount(): int
    {
        $paid = (int) $this->payed;
        if ($this->driver !== 'wallet' && $paid > 0) {
            $paid -= (int) round(app(\App\Services\Order\OrderService::class)->get_site_earn_from_transaction($paid));
        }

        return $paid + (int) $this->wallet_used + (int) $this->gift_withdraw;
    }

    public function siteEarn()
    {
        return $this->morphMany(SiteEarn::class, 'earnable');
    }

    public function getPayedForAttribute()
    {
        return is_null($this->attributes['payed_for']) ? 'wallet' : $this->attributes['payed_for'];
    }
    public function setInvoiceDetailsAttribute($value)
    {
        $this->attributes['invoice_details'] = serialize($value);
    }

    public function getInvoiceDetailsAttribute()
    {
        return isset($this->attributes['invoice_details']) ? unserialize($this->attributes['invoice_details']) : null;
    }

    public function setTransactionResultAttribute($value)
    {
        $this->attributes['transaction_result'] = serialize($value);
    }

    public function getTransactionResultAttribute()
    {
        return isset($this->attributes['transaction_result']) ? unserialize($this->attributes['transaction_result']) : null;
    }

    public function getStatusAttribute()
    {
        $status = $this->attributes['status'];

        $createdAt = $this->getAttribute('created_at');

        //Users Can't Complete Order After 2 Hours
        if ($createdAt) {
            $createdAt = new Carbon($createdAt);

            // بررسی اینکه آیا وضعیت سفارش PENDING است و آیا 2 ساعت گذشته است
            if ($status == PaymentStatuses::PENDING->value
                && (int) $createdAt->diffInHours(Carbon::now(), true) > PaymentStatuses::CONFIRMED->value) {
                $status = PaymentStatuses::FAILED->value;
            }

            // اگر وضعیت تغییر کرده، ذخیره‌سازی انجام شود
            if ($status != $this->attributes['status']) {
                $this->status = $status;
                $this->save();

                // the wallet money a combined payment took up front goes back with the expiry
                if ($status == PaymentStatuses::FAILED->value) {
                    app(\App\Services\Order\OrderWalletRefund::class)->refund($this);
                }
            }
        }

        return $this->attributes['status'];
    }
    public function status()
    {
        return PaymentStatuses::getStatusName($this->status);
    }

    public function product()
    {
        return $this->morphTo('payed_for', 'payed_for', 'payed_for_id');
    }

    public function hasProduct()
    {
        return !is_null($this->payed_for);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id')->first();
    }

    public function type()
    {
        return __("payments.types.{$this->payed_for}");
    }

    public function competitions()
    {
        return $this->morphedByMany(Competition::class, 'orderable');
    }

    public function title()
    {
        if ($this->hasProduct()) {
            $payed_for = $this->competitions()->first();
            if (!is_null($payed_for)) {
                return $payed_for->title;
            } else {
                return $this->type();
            }
        } else {
            return $this->type();
        }
    }

    public function payedAt()
    {
        return $this->status == 2 ?  PdateFormat($this->updated_at,"Y/n/j")  : null;
    }
    public function payedAtTime()
    {
        return $this->status == 2 ?  PdateFormat($this->updated_at,"Y/n/j-H:i") : null;
    }



    public function amount()
    {
        return number_format($this->payed, 0, ',', '.');
    }

    public function createdAt()
    {
        return PdateFormat($this->created_at,'Y/n/j');
    }
    public function createdAtTime()
    {
        return PdateFormat($this->created_at,"Y/n/j-H:i");
    }
    public function paymentId()
    {
        return $this->payment_id ?? '';
    }
    public function transaction_id()
    {
        return $this->transaction_id ?? '';
    }


    public function payed_for($name)
    {
        return self::getThePayedForName()[$name];
    }
    private static function getThePayedForName()
    {
        return [
            "User"         => 'ارتقاء حساب کاربری',
            "Competitions" => 'خرید بلیط',
            'wallet'       => 'شارژ کیف پول ',
        ];
    }

    public function getFinancialableType(): string
    {
        return $this->driver;
    }

    public function getPaymentId()
    {
        return $this->transaction_id();
    }

    public function getPayedAtTime()
    {
        return $this->payedAtTime() ;
    }

    public function getColorStatus()
    {
        return $this->status > 1  ?  "green" : "read" ;
    }

    public function generateTitleLinkForPaymentList()
    {
        $competition =  Competition::query()->find($this->payed_for_id);

        return Optional($competition)->displayNameWithLink();
    }

    public function generateTitleForPaymentList()
    {
       return $this->payed_for($this->payed_for) ;
    }

    public function getCreateTime()
    {
        return  $this->createdAtTime();

    }
}

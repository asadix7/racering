<?php

namespace App\Models;

use App\Services\Payment\FinancialableInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model implements  FinancialableInterface
{
    use HasFactory;

     public  const IS_WALLET_label = " کیف پول";

    const CREDIT = 0;// افزایش به کیف پول
    const DEBIT = 1 ;// کسر به کیف پول

    protected $fillable = ['user_id', 'amount',"data",
                'description', 'type', 'transactionable_id', 'transactionable_type'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transactionable()
    {
        return $this->morphTo();
    }

    public function siteEarn()
    {
        return $this->morphMany(SiteEarn::class, 'earnable');
    }


    public function title(){
        return $this->description;
    }

    public function type(){
        return "www";
    }


    public function payedAttime(){
        return PdateFormat($this->created_at,"Y.n.j H:i:s");
    }

    public function payedAt(){
        return PdateFormat($this->created_at);
    }
    public function status()
    {
        // اینجا می‌توانید بر اساس فیلدهای دیگر، وضعیت تراکنش را تعیین کنید
        if ($this->type == self::CREDIT) {
            return 'افزایش';  // اگر تراکنش از نوع CREDIT است، موفق بوده
        } elseif ($this->type == self::DEBIT) {
            return 'کاهش';  // اگر از نوع DEBIT است، ممکن است در حال پردازش باشد
        } else {
            return '-';  // در غیر این صورت، وضعیت نامشخص است
        }
    }

    public function amount(){
        return number_format((int)$this->amount);
    }


    public function getFinancialableType(): string
    {
        return self::IS_WALLET_label;

    }

    public function getPaymentId()
    {
        return "-";
    }

    public function getPayedAtTime()
    {
        return $this->payedAttime() ;
    }

    public function getColorStatus()
    {
        return $this->type > 0  ?  "read" : "green" ;
    }

    public function generateTitleForPaymentList()
    {
        return $this->description ;
    }
    public function generateTitleLinkForPaymentList()
    {
        if($this->transactionable_type == "Order"){
            return " تراکنش شماره " .$this->transactionable_id;
        }
        elseif($this->transactionable_type == "Competitions"){

            return "مسابقه  " .$this->transactionable()->first()?->displayNameWithLink();
        }

        return "-";
    }

    public function getCreateTime()
    {
        return PdateFormat($this->created_at,"Y/n/j-H:i:s");
    }

    public function getWalletBalanceLog()
    {
        return json_decode($this->data)?->walletBalance ??  0 ;
    }
}

<?php

namespace App\Models;

use App\Enums\FrozenAssetTypes;
use App\Models\Competition\Competition;
use App\Services\Payment\FinancialableInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FrozenAssets extends Model implements FinancialableInterface
{
    use HasFactory;
    public const IS_FROZEN_label = "مسدودی موقت ";

    protected $table    = 'frozen_assets';
    public $timestamps  = true;
    protected $fillable = [
        'id',
        'user_id',
        'competition_id',
        'type',
        'status',
        'amount',
        'created_at',
        'updated_at',
    ];



    public function meta()
    {
        return $this->morphMany(Meta::class, 'metable');
    }
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
    public function competition()
    {
        return $this->belongsTo(Competition::class, 'competition_id', 'id');
    }

    public function title()
    {
        return 'درخواست تسویه';
    }

    public function type()
    {
       // $type = config("app.frozenAsset.{$this->type}");

        return  FrozenAssetTypes::getTypeName($this->type);

    }

    public function status()
    {
        return config("app.frozenStatuses.{$this->status}") ?? config("app.frozenStatuses.{1}");
    }

    public function amount()
    {
        return number_format($this->amount, 0, ',', '.');
    }


    public function createdAttime()
    {
        return verta($this->created_at)->format('Y.n.j H:i:s');
    }

    public function payedAt()
    {
        return verta(is_null($this->updated_at))->format('Y . n . j');
    }
    public function payedAttime()
    {
        return verta(is_null($this->updated_at))->format('Y.n.j H:i:s');
    }
    public function competitionId()
    {
        return $this->competition_id;
    }

    public function transactionID()
    {
        $value = Optional($this->meta()->firstWhere("key", "result"))->value;
        if (is_null($value)) {
            return "";
        }

        return json_decode($value, true)["details"] ?? "";
    }

    public function getFinancialableType(): string
    {
        return self::IS_FROZEN_label;

    }

    public function getPaymentId()
    {
        return $this->transactionID();
    }

    public function getPayedAtTime()
    {
        return $this->payedAttime()  ;
    }
    public function getColorStatus()
    {
        if($this->status==2){
            return  "green" ;
        }elseif ($this->status==0){
            return  "red"  ;
        }
        return  "" ;
    }


    public function generateTitleLinkForPaymentList()
    {
        return "";
    }

    public function generateTitleForPaymentList()
    {
        if($this->type=="withdraw_request"){
            return "درخواست تسویه حساب";
        }

    }

    public function getCreateTime()
    {
        return PdateFormat($this->created_at,"Y/n/j-H:i");
    }
}

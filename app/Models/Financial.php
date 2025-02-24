<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Financial extends Model
{
    use HasFactory;
    protected $table    = 'financials';
    public $timestamps  = true;
    protected $fillable = [
        'id',
        'user_id',
        'financialable_type',
        'financialable_id',
        'created_at',
        'updated_at',
    ];

    public static function  gettypeOfFinancials (){
        return [
            "1" =>WalletTransaction::IS_WALLET_label,
            "2" =>Order::IS_ORDER_label ,
            "3" =>FrozenAssets::IS_FROZEN_label
        ];
    }


    public function user()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }
    public function financialable()
    {
        return $this->morphTo('financialable');
    }
}

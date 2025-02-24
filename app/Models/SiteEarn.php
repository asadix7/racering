<?php

namespace App\Models;

use App\Enums\SiteEarnTypesEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SiteEarn extends Model
{
    use HasFactory;
    protected $table    = 'site_earn_log';
    protected $fillable = [
        'type',
        'amount',
        'created_at',
        'updated_at',
    ];

    public function earnable()
    {
        return $this->morphTo();
    }


    public function type()
    {
        return SiteEarnTypesEnum::tryFrom($this->type)?->label();
    }



}

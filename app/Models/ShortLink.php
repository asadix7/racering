<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ShortLink extends Model
{
    protected $table    = 'shortlinks';
    public $timestamps  = true;
    protected $fillable = [
        'id',
        'code',
        'link',
        'created_at',
        'updated_at',
    ];
    public function setCodeAttribute($value)
    {
        if (is_null($value)) {
            while (true) {
                $code = Str::random(8);
                if (is_null(ShortLink::firstWhere('code', $code))) {
                    break;
                }
            }
        } else {
            $code = $value;
        }
        $this->attributes['code'] = $code;
    }
}

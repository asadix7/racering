<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Model;

class Card extends Model
{
    use UsesUuid;

    public $table       = 'cards';
    public $timestamps  = true;
    protected $fillable = [
        'id',
        'user_id',
        'name',
        'iban',
        'account_number',
        'status',
        'created_at',
        'updated_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function verified()
    {
        return $this->status == 1;
    }
}

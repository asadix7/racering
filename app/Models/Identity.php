<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Model;

class Identity extends Model
{
    use UsesUuid;

    public $table       = 'identity';
    public $timestamps  = true;
    protected $fillable = [
        'id',
        'user_id',
        'key',
        'value',
        'status',
        'created_at',
        'updated_at',
    ];
    public function setValueAttribute($value)
    {
        if (is_array($value)) {
            $this->attributes['value'] = json_encode($value);
            return;
        }
        $this->attributes['value'] = $value;
    }
    public function getValueAttribute($value)
    {
        $decodeValue = json_decode($value, true);
        if (is_array($decodeValue)) {
            return $decodeValue;
        }
        return $value;
    }
    public function verified()
    {
        return $this->status == 1;
    }
    public function mediaUrl($size = 'original')
    {
        if (is_array($this->value)) {
            return @$this->value[$size];
        } else {
            return $this->value;
        }
    }
    public function protectedMediaUrl(string $variant = 'original'): ?string
    {
        return $this->mediaUrl($variant)
            ? route('identity.media', ['identity' => $this, 'variant' => $variant])
            : null;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

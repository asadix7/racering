<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserProfileGame extends Model
{
    use HasFactory;

    protected $fillable = [
        'console_id',
        'user_id',
        'account_name',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function  console()
    {
        return $this->belongsTo(Console::class);
    }

    /**
     * Is this platform ID already registered by another user on any of the given consoles?
     */
    public static function isTakenByAnother(string $accountName, $consoleIds, $exceptUserId): bool
    {
        return static::where('account_name', $accountName)
            ->whereIn('console_id', $consoleIds)
            ->where('user_id', '!=', $exceptUserId)
            ->exists();
    }


}

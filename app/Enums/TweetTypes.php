<?php

namespace App\Enums;

enum TweetTypes: string
{
    case TEXT = 'text';
    case PHOTO  = 'photo';
    case VIDEO        = 'video';
    case AUDIO = 'audio';
    case COMPETITION = 'competition';
    case REPOST = 'repost';

    public function label(): string
    {
        return match ($this) {
            self::TEXT     => 'متن',
            self::PHOTO       => 'تصویر',
            self::VIDEO      => 'ویدئو',
            self::AUDIO     => 'موسیقی',
            self::COMPETITION     => 'اعلان مسابقه',
            self::REPOST   => 'بازنشر',
        };

    }


}

<?php

namespace App\Notifications\Match;

use App\Models\Competition\Competition;
use App\Models\Traits\MatchModelTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

// Tells the player who submitted a result whether the opponent accepted or rejected it
class MatchResultAnswered extends Notification
{
    use Queueable;

    private array $payload;

    /**
     * @param  Competition  $competition
     * @param  MatchModelTrait  $match
     */
    public function __construct($competition, $match, bool $accepted, string $responderName, bool $auto = false)
    {
        $matchTitle = "<a href='{$competition->url()}'>" . e($competition->title) . ' - ' . e($match->getNameOfStep()) . '</a>';

        $this->payload = [
            'title' => ($accepted ? 'تایید نتیجه توسط حریف ' : 'رد نتیجه توسط حریف ') . Str::limit($competition->title, 20),
            'text'  => $accepted
                ? "نتیجه‌ای که برای بازی {$matchTitle} ثبت کردید توسط <strong>" . e($responderName) . "</strong> تایید شد و نهایی گردید."
                : "نتیجه‌ای که برای بازی {$matchTitle} ثبت کردید توسط <strong>" . e($responderName) . "</strong> رد شد. نتیجه این بازی پس از بررسی اعتراض توسط برگزارکننده مشخص می‌شود.",
            'type'  => $accepted ? 'تایید نتیجه توسط حریف' : 'رد نتیجه توسط حریف',
        ];

        // nobody answered before the stage ended
        if ($auto) {
            $this->payload = [
                'title' => 'تایید خودکار نتیجه ' . Str::limit($competition->title, 20),
                'text'  => "نتیجه‌ای که برای بازی {$matchTitle} ثبت کردید به دلیل پایان مهلت مرحله، خودکار تایید شد و نهایی گردید.",
                'type'  => 'تایید خودکار نتیجه',
            ];
        }
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        return $this->payload;
    }
}

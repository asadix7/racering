<?php

namespace App\Notifications\competition;

use App\Enums\NotificationTypes;
use App\Models\Competition\Competition;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * به برگزارکننده اطلاع می‌دهد مسابقه لغو شد و چه مبلغی به عنوان کمیسیون لغو کسر شد
 */
class CompetitionCancelledOrganizerNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected Competition $competition,
        protected int $penalty = 0,
    ) {
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function text(): string
    {
        $text = "مسابقه «{$this->competition->title}» لغو شد.";

        $text .= $this->penalty > 0
            ? ' کمیسیون لغو مسابقه به مبلغ ' . number_format($this->penalty) . ' تومان از وجه بلوکه‌شده کسر و باقی‌مانده به کیف پول شما بازگشت.'
            : ' کمیسیون لغوی کسر نشد و وجه بلوکه‌شده به کیف پول شما بازگشت.';

        return $text;
    }

    public function toArray($notifiable)
    {
        return [
            'title'          => 'لغو مسابقه',
            'text'           => e($this->text()),
            'type'           => NotificationTypes::COMPETITION,
            'competition_id' => $this->competition->id,
        ];
    }
}

<?php

namespace App\Notifications\Match;

use App\Models\Competition\Competition;
use App\Models\MatchResultProposal;
use App\Models\Traits\MatchModelTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

// Sent to the opponent of the player who submitted a result; the lists render accept / reject for it
class MatchResultProposed extends Notification
{
    use Queueable;

    private array $payload;

    /**
     * @param  Competition  $competition
     * @param  MatchModelTrait  $match
     */
    public function __construct($competition, $match, MatchResultProposal $proposal, string $senderName)
    {
        $result = $match->has_host() && $match->has_guest()
            ? "{$proposal->host_score} - {$proposal->guest_score}"
            : '';

        $this->payload = [
            'title'          => 'ثبت نتیجه توسط حریف ' . Str::limit($competition->title, 20),
            'text'           => "حریف شما <strong>" . e($senderName) . "</strong> نتیجه بازی "
                . "<a href='{$competition->url()}'>" . e($competition->title) . ' - ' . e($match->getNameOfStep()) . "</a> "
                . ($result ? "را <span dir='ltr'>{$result}</span> " : '')
                . "ثبت کرده است. در صورت تایید، نتیجه نهایی می‌شود و در صورت رد، اعتراض شما ثبت خواهد شد.",
            'type'           => 'ثبت نتیجه توسط حریف',
            'match_id'       => (string) $match->id,
            'match_type'     => (int) $match->getMatchTypeID(),
            'competition_id' => $competition->id,
            'proposal_id'    => $proposal->id,
        ];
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

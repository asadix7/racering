<?php

namespace App\Notifications\Match;

use App\Models\Competition\Competition;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Grouping\GroupMatch;
use App\Models\Competition\Leauge\LeagueMatch;
use Illuminate\Notifications\Notification;

final class TeamMatchNotice extends Notification
{
    public function __construct(private Competition $competition, private Matches|GroupMatch|LeagueMatch $match, private string $kind)
    {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $host = e($this->match->host?->displayName() ?? '—');
        $guest = e($this->match->guest?->displayName() ?? '—');
        $title = $this->kind === 'result' ? 'نتیجه بازی تیمی' : 'زمان بازی تیمی';

        return [
            'title' => $title,
            'text' => $host.' - '.$guest.' | '.e($this->competition->title),
            'type' => $title,
            'match_id' => (string) $this->match->id,
            'competition_id' => $this->competition->id,
            'host_score' => $this->match->host_score,
            'guest_score' => $this->match->guest_score,
            'start_at' => (string) $this->match->start_at,
        ];
    }
}

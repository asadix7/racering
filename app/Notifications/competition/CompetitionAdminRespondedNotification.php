<?php

namespace App\Notifications\competition;

use App\Models\CompetitionAdmin;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** tells the inviter whether the invited admin accepted or rejected */
class CompetitionAdminRespondedNotification extends Notification
{
    use Queueable;

    public function __construct(public CompetitionAdmin $admin)
    {
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        $competition = $this->admin->competition;
        $user        = $this->admin->user;
        $accepted    = $this->admin->isAccepted();

        return [
            'title' => $accepted ? 'دعوت ادمین پذیرفته شد' : 'دعوت ادمین رد شد',
            'text'  => "<a href=\"{$user->url()}\">{$user->displayName()}</a> دعوت شما برای ادمین شدن در مسابقه <a href=\"{$competition->url()}\">{$competition->title}</a> را " . ($accepted ? 'پذیرفت' : 'رد کرد'),
            'type'  => 'دعوت ادمین',
        ];
    }
}

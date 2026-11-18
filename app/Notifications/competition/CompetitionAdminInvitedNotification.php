<?php

namespace App\Notifications\competition;

use App\Enums\CompetitionLogStatus;
use App\Models\CompetitionAdmin;
use App\Notifications\Channels\LogChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class CompetitionAdminInvitedNotification extends Notification
{
    use Queueable;

    public function __construct(public CompetitionAdmin $admin)
    {
    }

    public function via($notifiable)
    {
        return [LogChannel::class, 'database'];
    }

    public function toArray($notifiable)
    {
        $competition = $this->admin->competition;
        $inviter     = $this->admin->inviter ?? $competition->user;
        $permissions = implode('، ', $this->admin->permissionLabels());

        return [
            'title'           => 'دعوت به عنوان ادمین مسابقه ' . Str::limit($competition->title, 20),
            'text'            => "شما توسط <a href=\"{$inviter->url()}\">{$inviter->displayName()}</a> به عنوان ادمین مسابقه <a href=\"{$competition->url()}\">{$competition->title}</a> دعوت شده اید. دسترسی‌ها: {$permissions}. لطفا از گزینه های زیر تایید و یا رد کنید",
            'type'            => 'دعوت ادمین',
            'admin_invite_id' => $this->admin->id,
        ];
    }

    public function toLog($notifiable)
    {
        return [
            'competition_id' => $this->admin->competition_id,
            'type'           => CompetitionLogStatus::AdminInvite,
            'data'           => 'کاربر ' . $notifiable->displayNameWithlink() . ' به عنوان ادمین مسابقه دعوت شد ',
        ];
    }
}

<?php

namespace App\Notifications\User;

use App\Enums\NotificationTypes;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserSettingsChangedNotification extends Notification
{
    use Queueable;

    private $user;
    private $changes;
    private $original;

    public function __construct($user, $changes, $original)
    {
        $this->user     = $user;
        $this->changes  = $changes;
        $this->original = $original;
    }


    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['database'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        return (new MailMessage())
            ->line('The introduction to the notification.')
            ->action('Notification Action', url('/'))
            ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        $text  = $this->generateText($notifiable);
        $title = $type = NotificationTypes::CHANGE_USER_SETTING_TITLE;
        return [
            'title' => $title,
            'text'  => $text,
            'type'  => $type,
        ];
    }

    public function generateText($notifiable)
    {
        $filteredChanges = array_filter($this->changes, function ($value) {
            return is_string($value) || is_int($value);
        });

        $mappedChanges = $this->convertChangesToNames(array_flip($filteredChanges));

        return implode(" , ", $mappedChanges) . ' شما تغییر کرد ';
    }



    protected function convertChangesToNames(array $changes): array
    {
        $fieldMapping = [
            'password' => 'رمز عبور',
            'phone'    => 'شماره همراه',
        ];
        return array_filter(array_map(function ($field) use ($fieldMapping) {
            return $fieldMapping[$field] ?? null;
        }, $changes));
    }




    // افزودن متدهای getter برای تست
    public function getUser()
    {
        return $this->user;
    }

    public function getChanges()
    {
        return $this->changes;
    }

    public function getOriginal()
    {
        return $this->original;
    }
}

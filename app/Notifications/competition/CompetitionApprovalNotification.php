<?php

namespace App\Notifications\competition;

use App\Enums\NotificationTypes;
use App\Models\Competition\Competition;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Traits\NotifiableSmsTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * نتیجه بررسی مسابقه (یا ویرایش آن) توسط مدیریت سایت
 */
class CompetitionApprovalNotification extends Notification
{
    use Queueable;
    use NotifiableSmsTrait;

    protected Competition $competition;
    protected bool $approved;
    protected bool $isEdit;
    protected ?string $note;

    public function __construct(Competition $competition, bool $approved, bool $isEdit, ?string $note = null)
    {
        $this->competition = $competition;
        $this->approved    = $approved;
        $this->isEdit      = $isEdit;
        $this->note        = $note;
    }

    public function via($notifiable)
    {
        $channels = ['database'];

        if ($notifiable instanceof User && !empty($notifiable->email)) {
            $channels[] = 'mail';
        }
        if ($notifiable instanceof User && !empty($notifiable->phone) && $this->getPattern('competitionApproval')) {
            $channels[] = SmsChannel::class;
        }

        return $channels;
    }

    public function title(): string
    {
        $subject = $this->isEdit ? 'ویرایش مسابقه' : 'مسابقه';

        return $this->approved ? "{$subject} شما تایید شد" : "{$subject} شما رد شد";
    }

    public function text(): string
    {
        $title = $this->competition->title;

        if ($this->approved) {
            $text = $this->isEdit
                ? "تغییرات مسابقه «{$title}» توسط مدیریت سایت تایید و اعمال شد."
                : "مسابقه «{$title}» توسط مدیریت سایت تایید و در سایت منتشر شد.";
        } else {
            $text = $this->isEdit
                ? "تغییرات مسابقه «{$title}» توسط مدیریت سایت رد شد و اطلاعات قبلی مسابقه حفظ شد."
                : "مسابقه «{$title}» توسط مدیریت سایت رد شد. وجه بلوکه شده به کیف پول شما بازگشت. پس از اصلاح می‌توانید دوباره آن را برای بررسی ارسال کنید.";
        }

        if (!empty($this->note)) {
            $text .= ($this->approved ? "\nتوضیحات مدیریت: " : "\nدلیل رد: ") . $this->note;
        }

        return $text;
    }

    public function toMail($notifiable)
    {
        $mail = (new MailMessage())
            ->subject($this->title() . ' - ' . $this->competition->title)
            ->greeting('سلام ' . $notifiable->displayName());

        foreach (explode("\n", $this->text()) as $line) {
            $mail->line($line);
        }

        return $mail->action('مشاهده مسابقه', route('dashboard.competitions.edit', $this->competition->id));
    }

    public function toSms($notifiable)
    {
        $this->setSenderData(User::query()->where('username', 'admin')->first());
        $this->setReceiverData($notifiable);

        if (empty($notifiable->phone)) {
            return false;
        }

        return [
            'pattern'        => $this->getPattern('competitionApproval'),
            'receiverNumber' => $notifiable->phone,
            'senderData'     => $this->getSenderData(),
            'patternValues'  => [
                'tornument' => Str::limit($this->competition->title, 40),
                'status'    => $this->approved ? 'تایید شد' : 'رد شد',
            ],
        ];
    }

    public function toArray($notifiable)
    {
        return [
            'title'          => e($this->title()),
            'text'           => nl2br(e($this->text())),
            'type'           => NotificationTypes::COMPETITION,
            'competition_id' => $this->competition->id,
            'approved'       => $this->approved,
        ];
    }
}

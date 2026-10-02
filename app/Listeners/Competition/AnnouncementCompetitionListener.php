<?php

namespace App\Listeners\Competition;

use App\Enums\CompetitionLogStatus;
use App\Events\Competition\AnnouncementCompetitionEvent;
use App\Models\Competition\Competition;
use App\Notifications\Channels\LogChannel;
use App\Notifications\competition\CompetitionAnnouncements;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class AnnouncementCompetitionListener
{
    /**
     * Handle the event.
     *
     * @param  \App\Events\Competition\AnnouncementCompetitionEvent  $event
     * @return void
     */
    public function handle(AnnouncementCompetitionEvent $event)
    {
        $announcement = $event->announcement;
        $competition  = $event->competition;

        $this->setCompetitionLogChanges($competition, $announcement);
        $this->invokeNotification($competition, $announcement);
    }

    protected function setCompetitionLogChanges(Competition $competition, $announcement)
    {
        $announcement = $announcement->toArray();

        $title = $announcement["title"] ?? "-";

        $log = new LogChannel();
        $log->invokeStoreLog([
            'competition_id'  => $competition->id,
            'type'            => CompetitionLogStatus::Aannouncement,
            'additional_data' => $announcement,
            'data'            => " اطلاعیه جدیدی  با عنوان $title   ثبت شد ",
        ]);
    }


    private   function invokeNotification(Competition $competition, $announcement)
    {
        $this->notifyFollowers($competition, $announcement);
        $this->notifyParticipants($competition, $announcement);
    }
    protected function notifyFollowers(Competition $competition, $announcement)
    {
        try {
            $followers        = $competition->followers()->get();
            $participants     = $competition->participants()->with("user")->get();
            $followerUsers    = $followers->pluck('user');
            $participantUsers = $participants->pluck('user');

            // حذف کاربران تکراری (با توجه به id)
            $filteredFollowerUsers = $followerUsers->diff($participantUsers);

            if ($filteredFollowerUsers->isNotEmpty()) {
                Notification::send($filteredFollowerUsers, new CompetitionAnnouncements($announcement, $competition, false));
            }
        } catch (\Throwable $e) {
            Log::error('Failed to notify followers:', [
                'competition_id' => $competition->id,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            // اگر نیاز باشد می‌توانید خطا را مجدداً پرتاب کنید یا پاسخ مناسبی برگردانید
            throw $e;
        }
    }
    protected function notifyParticipants(Competition $competition, $announcement)
    {


        foreach ($competition->participantsWithUser as $participant) {
            try {
                $participant->user->notify(new CompetitionAnnouncements($announcement, $competition, true));
            }
            catch (\Throwable $e) {
                Log::build([
                    'driver' => 'single',
                    'path' => storage_path('logs/AnnouncementCompetitionListener.log'), // مسیر فایل لاگ
                ])->error('Error: ' . $e->getMessage(),[
                    'announcement' => $announcement,
                    'competition_id' => $competition->id ?? 'N/A',
                    'participant_id' => $participant->id ?? 'N/A',
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]
                );

                // نمایش مقادیر برای دیباگ
               // dd($announcement, $competition, $participant,$e->getMessage(),$e->getFile());
            }

        }
    }

}

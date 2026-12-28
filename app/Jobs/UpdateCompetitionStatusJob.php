<?php

namespace App\Jobs;

use App\Enums\CompetitionStatus;
use App\Models\Competition\Competition;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class UpdateCompetitionStatusJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        // Drafts and unscheduled competitions have no running lifecycle yet.
        $competitions = Competition::where('publish', Competition::IS_PUBLISH)
            ->whereNotNull('start_at')
            ->whereNotIn('status', [
                CompetitionStatus::DRAFT,
                CompetitionStatus::CANCELED,
                CompetitionStatus::FINISHED,
            ])->get();

        /** @var Competition $competition */
        foreach ($competitions as $competition) {
            $diff = (int) Carbon::now()->diffInMinutes(Carbon::parse($competition->start_at), false);

            if (is_null($competition->end_at) && !is_null($competition->start_at)) {
                if ($diff > 0) {
                    // شروع نشده
                    $status = CompetitionStatus::SIGNING_UP;
                } else {
                    // شروع شده
                    $status = $competition->startedStatus();
                }
            } else {
                $status = CompetitionStatus::FINISHED;
            }

            // اگر وضعیت تغییر کرده است، آن را ذخیره کنید
            if ($status != $competition->status) {
                try {
                    $previous = (int) $competition->status;
                    $competition->status = $status;
                    $competition->save();
                    if ($competition->is_team && $competition->is_public && $competition->isVisible()
                        && $previous === CompetitionStatus::SIGNING_UP && $status === CompetitionStatus::IN_PROGRESS) {
                        app(\App\Services\Team\TeamFollowerEvents::class)->enqueue('start', (string) $competition->id);
                    }
                } catch (\Throwable $e) {
                    // a failing notification for one competition must not block the rest
                    report($e);
                }
            }
        }
    }

}

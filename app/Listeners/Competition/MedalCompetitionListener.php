<?php

namespace App\Listeners\Competition;

use App\Enums\CompetitionLogStatus;
use App\Events\Competition\SetMedalEvent;
use App\Models\Competition\Competition;
use App\Notifications\Channels\LogChannel;

class MedalCompetitionListener
{
    protected $event;


    /**
     * Handle the event.
     *
     * @param  \App\Events\Competition\SetMedalEvent  $event
     * @return void
     */
    public function handle(SetMedalEvent $event)
    {
        $competition = $event->competition;
        $medal       = $event->medal;
        $displayName = $event->participant->displayNameWithlink();
        $placement   = $event->placement;


        $this->setCompetitionLogChanges($competition, $displayName, $placement);
    }


    protected function setCompetitionLogChanges(Competition $competition, $displayName, $placement)
    {
        $log = new LogChannel();


        $log->invokeStoreLog([
            'competition_id' => $competition->id,
            'type'           => CompetitionLogStatus::SetMedal,
            'data'           => "$displayName  رتبه $placement رو کسب کرد ",
        ]);
    }


    protected function convertChangesToName($changes)
    {
        $fieldMapping = [
            'start_at' => 'زمان شروع ',
            'slug'     => 'لینک  ',
            'content'  => ' توضیحات ',
            'Prizes'   => 'جوایز ',
            'rules'    => 'قوانین',
        ];

        $mappedChanges = [];
        foreach ($changes as $field) {
            if (isset($fieldMapping[$field])) {
                $mappedChanges[] = $fieldMapping[$field];
            }
        }

        return $mappedChanges;
    }
}

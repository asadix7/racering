<?php

namespace App\Services;

use App\Enums\CompetitionLogStatus;
use App\Models\Competition\Competition;
use App\Notifications\Channels\LogChannel;

class CompetitionLogger
{
    public function setCompetitionLogChanges(Competition $competition, array $changes, $oldData = null): void
    {
        $otherChanges = $this->setLogForCustomText($competition, $changes, $oldData);
        if ($otherChanges) {
            $mappedChanges = $this->convertChangesToNames($otherChanges);
            $type          = CompetitionLogStatus::ChangeData;
            $text          = implode(" , ", $mappedChanges) . ' مسابقه تغییر کرد ';
            $this->invokeCompetitionLog($competition, $type, $text);
        }
    }

    private function setLogForCustomText(Competition $competition, $changes, $oldData = null)
    {
        $otherChanges = [];
        $type         = CompetitionLogStatus::ChangeData;
        foreach ($changes as $field => $value) {
            switch ($field) {
                case "start_at":
                    $text = CompetitionLogStatus::generateStartTimeChangeText($competition);
                    $this->invokeCompetitionLog($competition, $type, $text);
                    break;
                case "Prizes":
                    $text = CompetitionLogStatus::generateStartTimeChangeText($competition, $changes, $oldData);
                    $this->invokeCompetitionLog($competition, $type, $text);
                    break;
                case "" . CompetitionLogStatus::CANCELING_KEY_ACTION . "":
                    $text = CompetitionLogStatus::generateCancelingText($competition);
                    $type = CompetitionLogStatus::CANCELED;
                    $this->invokeCompetitionLog($competition, $type, $text);
                    break;
                case "StartGame":
                    $text = CompetitionLogStatus::generateStartingText($competition);
                    $type = CompetitionLogStatus::Start;
                    $this->invokeCompetitionLog($competition, $type, $text);
                    break;
                default:
                    $otherChanges[] = $field;
                    break;
            }
        }
        return $otherChanges;
    }

    protected function convertChangesToNames(array $changes): array
    {
        $fieldMapping = [
            'slug'    => 'لینک',
            'content' => 'توضیحات',
            'rules'   => 'قوانین',
        ];

        return array_filter(array_map(function ($field) use ($fieldMapping) {
            return $fieldMapping[$field] ?? null;
        }, $changes));
    }

    private function invokeCompetitionLog(Competition $competition, string $type, string $text, array $changes = []): void
    {
        $log = new LogChannel();
        $log->invokeStoreLog([
            'competition_id'  => $competition->id,
            'type'            => $type,
            'additional_data' => json_encode($changes),
            'data'            => $text,
        ]);
    }
}

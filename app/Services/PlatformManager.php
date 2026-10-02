<?php

namespace App\Services;

class PlatformManager
{
    /**
     * @throws \Exception
     */
    public function addPlatformsToCompetition($competition, array $data)
    {
        try {
            if ($competition->game()->count() > 0) {

                $validConsoles = $competition->game()->consoles()->pluck('consoles.id')->toArray();

                $newConsoles = collect($data['platforms'] ?? [])
                    ->filter(fn($id) => in_array($id, $validConsoles))
                    ->toArray();

                // چه لیست پر باشه چه خالی، sync کن
                $competition->consoles()->sync($newConsoles);
            }
        }
        catch (\Exception $e) {
            throw $e;

        }

    }
}


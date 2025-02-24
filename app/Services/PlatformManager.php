<?php

namespace App\Services;

class PlatformManager
{
    public function addPlatformsToCompetition($competition, array $data)
    {
        if (!empty($competition->game()) && $data['platforms'] ?? '') {
            $validConsoles = $competition->game()->consoles()->get()->pluck('id');
            collect($data['platforms'])->each(function ($console_id) use ($validConsoles, $competition) {
                if ($validConsoles->has($console_id)) {
                    $competition->consoles()->attach($console_id);
                }
            });
        }
    }
}

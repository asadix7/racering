<?php

namespace App\Services;

class LocationManager
{
    public function addLocationToCompetition($competition, array $data)
    {
        if ($data['is_presence'] ?? false) {
            $competition->update([
                'province_id' => $data['province'],
                'city_id'     => $data['city'],
                'address'     => $data['address'],
            ]);
            $competition->meta()->updateOrCreate(['key' => 'latitude'], ['value' => $data['latitude']]);
            $competition->meta()->updateOrCreate(['key' => 'longitude'], ['value' => $data['longitude']]);
        }
    }
}

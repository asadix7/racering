<?php

namespace App\Services;

use App\Models\Competition\Competition;

class RestrictionsManager
{
    public function addRestrictionsToCompetition(Competition $competition, array $data)
    {
        if ($data['have_restrictions'] ?? []) {
            // حذف محدودیت‌های قبلی
            $competition->restrictions()->delete();

            // ذخیره محدودیت‌ها
            $competition->restrictions()->create([
                'min_age'      => (int) $data['min_age'],
                'max_age'      => (int) $data['max_age'],
                'gender'       => (int) $data['gender'],
                'province'     => (int) $data['restric_province'],
                'city'         => (int) $data['restric_city'],
                'ranking_from' => (int) $data['ranking_from'],
                'ranking_to'   => (int) $data['ranking_to'],
            ]);
        }
    }
}

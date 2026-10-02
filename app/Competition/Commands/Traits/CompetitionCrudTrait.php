<?php

namespace App\Competition\Commands\Traits;

trait CompetitionCrudTrait
{
    public function save_restrictions($request, $competition)
    {
        // حذف محدودیت‌های قبلی
        $competition->restrictions()->delete();

        if ($request->get('have_restrictions')) {
            // ذخیره محدودیت‌ها
            $competition->restrictions()->create([
                'min_age'      => (int)$request->get('min_age'),
                'max_age'      => (int)$request->get('max_age'),
                'gender'       => (int)$request->get('gender'),
                'province'     => (int)$request->get('restric_province'),
                'city'         => (int)$request->get('restric_city'),
                'ranking_from' => (int)$request->get('ranking_from'),
                'ranking_to'   => (int)$request->get('ranking_to'),
            ]);
        }
    }
}

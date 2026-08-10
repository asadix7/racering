<?php
namespace App\Traits;

use Illuminate\Database\Eloquent\Model;

trait RegistersViews
{
    public function registerView(Model $model)
    {
//        $model->views()->firstOrCreate([
//            'ip' => request()->ip(),
//        ]);
    }
    public function uniqueCount(Model $model): int
    {
        return $model->views()
            ->distinct('ip')
            ->count('ip');
    }
}

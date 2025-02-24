<?php

namespace App\Services\Order;

use Illuminate\Database\Eloquent\Relations\Relation;


class OrderableFactory
{
    public static function create(string $type, int $id)
    {
        $modelClass = Relation::getMorphedModel($type);
        return (new $modelClass())->findOrFail($id);
    }

}
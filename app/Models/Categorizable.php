<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Categorizable extends Model
{
    use HasFactory;
    public $table      = 'categorizables';
    public $timestamps = true;

    protected $fillable = [
        'id',
        'category_id',
        'categorizable_type',
        'categorizable_id',
        'created_at',
        'updated_at',
    ];

    public function related()
    {
        return $this->hasOne(Category::class, 'id', 'category_id')->first();
    }
}

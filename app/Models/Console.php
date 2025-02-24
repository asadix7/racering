<?php

namespace App\Models;

use App\Models\Competition\Competition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Console extends Model
{
    use HasFactory;
    protected $table    = 'consoles';
    public $timestamps  = true;
    protected $fillable = [
        'id',
        'name',
        'faName',
        'slug',
        'icon',
        'description',
        'created_at',
        'updated_at',
    ];
    public function name($type = 'fa')
    {
        if ($type == 'fa') {
            return $this->faName ?: $this->name;
        } else {
            return $this->name ?: $this->faName;
        }
    }
    public function games()
    {
        return $this->morphedByMany(Game::class, 'consolable');
    }
    public function competitions()
    {
        return $this->morphedByMany(Competition::class, 'consolable');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;
    protected $table    = 'categories';
    protected $fillable = [
        'id',
        'slug',
        'name',
        'parent_id',
        'description',
        'user_id',
        'created_at',
        'updated_at',
    ];

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    // Define the relationship with the child categories
    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }
    public function games()
    {
        return $this->morphedByMany(Game::class, 'categorizable');
    }
    public function tickets()
    {
        return $this->morphedByMany(Ticket::class, 'categorizable');
    }
    public function blogPosts()
    {
        return $this->morphedByMany(BlogPost::class, 'categorizable');
    }
    public function faqs()
    {
        return $this->morphedByMany(FAQ::class, 'categorizable');
    }
}

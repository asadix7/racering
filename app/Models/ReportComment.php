<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportComment extends Model
{
    use HasFactory;
    protected $table    = 'comment_report';
    protected $fillable = [
        'reportable_id',
        'reportable_type',
        'user_id',
        'message',
        'created_at',
        'updated_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function reportable()
    {
        return $this->morphTo();
    }

    // Backward compatibility method for comments
    public function comment()
    {
        return $this->belongsTo(Comment::class, 'reportable_id', 'id')
                    ->where('reportable_type', 'App\\Models\\Comment');
    }
}

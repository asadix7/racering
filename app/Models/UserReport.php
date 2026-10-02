<?php

namespace App\Models;

use App\Enums\ReportStatusEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'reporter_id',
        'reported_user_id',
        'message',
        'status',
    ];


    public function reporter() :BelongsTo
    {
        return $this->belongsTo(User::class, "reporter_id");
    }

    public function reportedUser() : BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    public function getStatusName(): string
    {
        return  ReportStatusEnum::tryFrom($this->status)?->label() ?? "وضعیت نامعتبر" ;
    }




}

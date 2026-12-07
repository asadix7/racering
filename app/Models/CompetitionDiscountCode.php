<?php

namespace App\Models;

use App\Enums\CompetitionDiscountCodeStatus;
use App\Models\Competition\Competition;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompetitionDiscountCode extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'user_id','status', 'competition_id', 'amount'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function competition()
    {
        return $this->belongsTo(Competition::class);
    }

    public function getValueAttribute()
    {
        return (int) $this->amount;
    }

    public function getDeleteUlr()
    {
        if($this->status== CompetitionDiscountCodeStatus::UN_USED->value){
            return   route("dashboard.competitionCoupon.delete",["id"=>$this->id]);
        }
        return  "-";
    }

    public function getStatusAttribute()
    {
        $diff = (int) Carbon::parse($this->updated_at)->diffInMinutes(Carbon::now(), true) ;

        if ($diff > 1) {
            if ($this->attributes['status'] == CompetitionDiscountCodeStatus::RESERVED->value) {

                $this->attributes['status'] = CompetitionDiscountCodeStatus::UN_USED->value;
                $this->save();
                return 0;
            }
        }

        return $this->attributes['status'];
    }



}

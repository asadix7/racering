<?php

namespace App\Models;

use App\Enums\CompetitionTypes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Options extends Model
{
    use HasFactory;
    protected $table    = 'options';
    public $timestamps  = true;
    protected $fillable = [
        'id',
        'key',
        'value',
        'created_at',
        'updated_at',
    ];

    public function getRegularTypes(): array
    {
        $items = json_decode(optional(Options::firstWhere('key', 'RegularTypes'))->value, true);
        return $this->prepareType($items);
    }
    public function getVipTypes(): array
    {
        $items = json_decode(optional(Options::firstWhere('key', 'VipTypes'))->value, true);
        return $this->prepareType($items);
    }

    private function prepareType(array $items): array
    {
        $types   = [];
        $allType = array_column(CompetitionTypes::getAllTypes(), null, "id");
        foreach ($items as $item) {
            if (isset($allType[$item])) {
                $types[] = $allType[$item];
            }
        }
        return $types;
    }

    public function getMaxEliminationCapacity(): int
    {
        return  $this->getVipCapacity();
    }
    public function getMaxGroupCapacity(): int
    {
        return  $this->getVipCapacity();
    }
    public function getMaxLeagueCapacity(): int
    {
        return  $this->getVipCapacity();
    }
    public function getVipCapacity()
    {
        return optional(Options::firstWhere('key', 'VIPCapacity'))->value;
    }
    public function getRegularCapacity()
    {
        return optional(Options::firstWhere('key', 'regularCapacity'))->value;
    }

    public function getRegularMaxEntryPrice(): float
    {
        return optional(Options::firstWhere('key', 'regularEntryPrice'))->value;
    }

    public function getMaxEntryPrice(): float
    {
        return optional(Options::firstWhere('key', 'VIPEntryPrice'))->value;
    }

    public function getMaxAwards(): float
    {
        return optional(Options::firstWhere('key', 'VIPMaxAwards'))->value;
    }
    public function getRegularMaxAwards(): float
    {
        return optional(Options::firstWhere('key', 'regularMaxAwards'))->value;
    }

    public function getVipMaxMonthlyCompetitions(): int
    {
        return optional(Options::firstWhere('key', 'vipMaxMonthlyCompetitions'))->value;
    }

    public function getRegularMaxMonthlyCompetitions(): int
    {
        return  optional(Options::firstWhere('key', 'regularMaxMonthlyCompetitions'))->value;
    }

    public function getVipCommission(): float
    {
        return  optional(Options::firstWhere('key', 'VipCommission'))->value;
    }

    public function getSMSCommission(): float
    {
        return  optional(Options::firstWhere('key', 'SMSCommission'))->value;
    }


    public function getRegularCommission(): float
    {
        return  optional(Options::firstWhere('key', 'regularCommission'))->value;
    }
}

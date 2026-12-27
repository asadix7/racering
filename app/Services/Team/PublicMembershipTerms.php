<?php

namespace App\Services\Team;

use App\Models\Team;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Only publish human-readable admission rules, never visitor attributes or raw JSON. */
final class PublicMembershipTerms
{
    public function __construct(private TeamMembershipConditions $conditions) {}

    /** @return array{game: list<array{label:string,value:string}>, team: list<array{label:string,value:string}>} */
    public function forTeam(Team $team): array
    {
        $game = $this->conditions->decode($team->game?->team_membership_conditions);
        $rules = $this->conditions->decode($team->membership_conditions);
        $labels = [
            'min_age'=>'حداقل سن', 'max_age'=>'حداکثر سن',
            'min_rank'=>'حداقل رتبه', 'max_rank'=>'حداکثر رتبه',
            'min_level'=>'حداقل سطح', 'max_level'=>'حداکثر سطح',
            'country_id'=>'کشور', 'province_id'=>'استان', 'gender'=>'جنسیت',
        ];
        $countries = array_filter([$game['country_id'] ?? null, $rules['country_id'] ?? null], 'is_int');
        $provinces = array_filter([$game['province_id'] ?? null, $rules['province_id'] ?? null], 'is_int');
        $countryNames = $countries ? DB::table('countries')->whereIn('id', $countries)->pluck('name', 'id')->all() : [];
        $provinceNames = $provinces ? DB::table('provinces')->whereIn('id', $provinces)->pluck('name', 'id')->all() : [];
        $levels = [];
        if (isset($game['min_level']) || isset($game['max_level']) || isset($rules['min_level']) || isset($rules['max_level'])) {
            try {
                $levels = array_column($this->conditions->levelChoices(), 'name', 'ordinal');
            } catch (ValidationException) {
                // A missing level configuration must not be presented as unrestricted.
            }
        }
        $project = static function (array $source) use ($labels, $countryNames, $provinceNames, $levels): array {
            $items = [];
            foreach ($labels as $key => $label) {
                if (!array_key_exists($key, $source)) {
                    continue;
                }
                $value = $source[$key];
                $display = !is_int($value) ? 'نیازمند بررسی' : match ($key) {
                    'country_id' => $countryNames[$value] ?? 'نیازمند بررسی',
                    'province_id' => $provinceNames[$value] ?? 'نیازمند بررسی',
                    'min_level', 'max_level' => $levels[$value] ?? 'نیازمند بررسی',
                    'gender' => config('app.genders.'.$value.'.name', 'نیازمند بررسی'),
                    'min_age', 'max_age' => $value.' سال',
                    default => (string) $value,
                };
                $items[] = ['label'=>$label, 'value'=>(string) $display];
            }
            return $items;
        };
        return ['game'=>$project($game), 'team'=>$project($rules)];
    }
}

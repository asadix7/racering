<?php

namespace App\Services\Team;

use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Morilog\Jalali\Jalalian;

class TeamMembershipConditions
{
    public function normalize(array $conditions): array
    {
        $data = Validator::make(['conditions' => $conditions], [
            'conditions' => ['present', 'array:min_age,max_age,min_rank,max_rank,country_id,province_id,gender'],
            'conditions.min_age' => ['sometimes', 'integer', 'between:0,120'],
            'conditions.max_age' => ['sometimes', 'integer', 'between:0,120'],
            'conditions.min_rank' => ['sometimes', 'integer', 'min:0'],
            'conditions.max_rank' => ['sometimes', 'integer', 'min:0'],
            'conditions.country_id' => ['sometimes', 'integer', 'exists:countries,id'],
            'conditions.province_id' => ['sometimes', 'integer', 'exists:provinces,id'],
            'conditions.gender' => ['sometimes', 'integer', 'in:1,2'],
        ])->validate()['conditions'];

        $data = array_map(fn ($value) => (int) $value, $data);
        foreach (['age', 'rank'] as $field) {
            if (isset($data['min_'.$field], $data['max_'.$field]) && $data['min_'.$field] > $data['max_'.$field]) {
                $this->fail('Invalid membership range.');
            }
        }
        if (isset($data['country_id'], $data['province_id']) && !DB::table('provinces')
            ->where('id', $data['province_id'])->where('country_id', $data['country_id'])->exists()) {
            $this->fail('Province does not belong to selected country.');
        }
        ksort($data);

        return $data;
    }

    public function assertEligible(User $member, Game $game, ?Team $team = null): void
    {
        // Independent checks enforce intersection, never allow a team to weaken a game rule.
        $this->check($member, $game, $this->decode($game->team_membership_conditions));
        if ($team) {
            $this->check($member, $game, $this->decode($team->membership_conditions));
        }
    }

    public function decode(?string $value): array
    {
        return $value === null ? [] : json_decode($value, true, 512, JSON_THROW_ON_ERROR);
    }

    private function check(User $member, Game $game, array $conditions): void
    {
        foreach (['country_id', 'province_id', 'gender'] as $field) {
            if (isset($conditions[$field]) && (int) $member->{$field} !== (int) $conditions[$field]) {
                $this->fail('Membership location condition not met.');
            }
        }
        if (isset($conditions['min_age']) || isset($conditions['max_age'])) {
            $raw = (string) $member->getRawOriginal('birthday');
            try {
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
                    $this->fail('A valid birthday is required.');
                }
                $year = (int) substr($raw, 0, 4);
                $date = $year < 1700
                    ? CarbonImmutable::instance(Jalalian::fromFormat('Y-m-d', $raw)->toCarbon())
                    : CarbonImmutable::createFromFormat('!Y-m-d', $raw);
                if (!$date || $date->isFuture() || $date->age < ($conditions['min_age'] ?? 0)
                    || $date->age > ($conditions['max_age'] ?? 120)) {
                    $this->fail('Membership age condition not met.');
                }
            } catch (\Exception $exception) {
                $this->fail('Membership age condition not met.');
            }
        }
        if (isset($conditions['min_rank']) || isset($conditions['max_rank'])) {
            $rank = $member->meta()->where('key', 'Game_Rank_'.$game->id)->latest('id')->lockForUpdate()->first()?->value;
            if (!is_numeric($rank) || (int) $rank < ($conditions['min_rank'] ?? 0)
                || (int) $rank > ($conditions['max_rank'] ?? PHP_INT_MAX)) {
                $this->fail('Membership rank condition not met.');
            }
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['membership' => $message]);
    }
}

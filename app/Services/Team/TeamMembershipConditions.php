<?php

namespace App\Services\Team;

use App\Models\Game;
use App\Models\Options;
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
            'conditions' => ['present', 'array:min_age,max_age,min_rank,max_rank,min_level,max_level,country_id,province_id,gender'],
            'conditions.min_age' => ['sometimes', 'integer', 'between:0,120'],
            'conditions.max_age' => ['sometimes', 'integer', 'between:0,120'],
            'conditions.min_rank' => ['sometimes', 'integer', 'min:0'],
            'conditions.max_rank' => ['sometimes', 'integer', 'min:0'],
            'conditions.min_level' => ['sometimes', 'integer', 'min:1'],
            'conditions.max_level' => ['sometimes', 'integer', 'min:1'],
            'conditions.country_id' => ['sometimes', 'integer', 'exists:countries,id'],
            'conditions.province_id' => ['sometimes', 'integer', 'exists:provinces,id'],
            'conditions.gender' => ['sometimes', 'integer', 'in:1,2'],
        ])->validate()['conditions'];

        $data = array_map(fn ($value) => (int) $value, $data);
        foreach (['age', 'rank', 'level'] as $field) {
            if (isset($data['min_'.$field], $data['max_'.$field]) && $data['min_'.$field] > $data['max_'.$field]) {
                $this->fail('بازه شرایط عضویت معتبر نیست.');
            }
        }
        if (isset($data['country_id'], $data['province_id']) && !DB::table('provinces')
            ->where('id', $data['province_id'])->where('country_id', $data['country_id'])->exists()) {
            $this->fail('استان انتخاب‌شده متعلق به کشور انتخابی نیست.');
        }
        if (isset($data['min_level']) || isset($data['max_level'])) {
            $count = count($this->thresholds());
            if (($data['min_level'] ?? 1) > $count || ($data['max_level'] ?? 1) > $count) {
                $this->fail('سطح عضویت انتخاب‌شده معتبر نیست.');
            }
        }
        ksort($data);

        return $data;
    }

    public function assertEligible(User $member, Game $game, ?Team $team = null, bool $lock = true): void
    {
        // Independent checks enforce intersection, never allow a team to weaken a game rule.
        $this->check($member, $game, $this->decode($game->team_membership_conditions), $lock);
        if ($team) {
            $this->check($member, $game, $this->decode($team->membership_conditions), $lock);
        }
    }

    public function decode(?string $value): array
    {
        return $value === null ? [] : json_decode($value, true, 512, JSON_THROW_ON_ERROR);
    }

    private function check(User $member, Game $game, array $conditions, bool $lock): void
    {
        foreach (['country_id', 'province_id', 'gender'] as $field) {
            if (isset($conditions[$field]) && (int) $member->{$field} !== (int) $conditions[$field]) {
                $this->fail('شرایط جغرافیایی عضویت برقرار نیست.');
            }
        }
        if (isset($conditions['min_age']) || isset($conditions['max_age'])) {
            $raw = (string) $member->getRawOriginal('birthday');
            try {
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
                    $this->fail('تاریخ تولد معتبر در پروفایل کاربر لازم است.');
                }
                $year = (int) substr($raw, 0, 4);
                $date = $year < 1700
                    ? CarbonImmutable::instance(Jalalian::fromFormat('Y-m-d', $raw)->toCarbon())
                    : CarbonImmutable::createFromFormat('!Y-m-d', $raw);
                if (!$date || $date->isFuture() || $date->age < ($conditions['min_age'] ?? 0)
                    || $date->age > ($conditions['max_age'] ?? 120)) {
                    $this->fail('شرایط سنی عضویت برقرار نیست.');
                }
            } catch (\Exception $exception) {
                $this->fail('شرایط سنی عضویت برقرار نیست.');
            }
        }
        if (isset($conditions['min_rank']) || isset($conditions['max_rank'])
            || isset($conditions['min_level']) || isset($conditions['max_level'])) {
            $query = $member->meta()->where('key', 'Game_Rank_'.$game->id)->latest('id');
            $rank = ($lock ? $query->lockForUpdate() : $query)->first()?->value;
            if (!is_numeric($rank) || (int) $rank < ($conditions['min_rank'] ?? 0)
                || (int) $rank > ($conditions['max_rank'] ?? PHP_INT_MAX)) {
                $this->fail('شرایط رتبه عضویت برقرار نیست.');
            }
            if (isset($conditions['min_level']) || isset($conditions['max_level'])) {
                $thresholds = $this->thresholds($lock);
                $level = 0;
                foreach ($thresholds as $threshold) {
                    if ((int) $rank >= $threshold) {
                        $level++;
                    }
                }
                if ($level < ($conditions['min_level'] ?? 1)
                    || $level > ($conditions['max_level'] ?? count($thresholds))
                    || ($conditions['min_level'] ?? 1) > count($thresholds)
                    || ($conditions['max_level'] ?? 1) > count($thresholds)) {
                    $this->fail('شرایط سطح عضویت برقرار نیست.');
                }
            }
        }
    }

    /** Ascending, distinct thresholds from the existing site level configuration. */
    private function thresholds(bool $lock = true): array
    {
        return array_values($this->namedThresholds($lock));
    }

    /** Same ordered source for validation and UI; no duplicate level mapping. */
    public function levelChoices(): array
    {
        $choices = [];
        foreach ($this->namedThresholds() as $name => $threshold) {
            $choices[] = ['ordinal' => count($choices) + 1, 'name' => (string) $name, 'threshold' => $threshold];
        }

        return $choices;
    }

    private function namedThresholds(bool $lock = true): array
    {
        $query = Options::query()->where('key', 'levels');
        if ($lock && DB::transactionLevel() > 0) {
            $query->lockForUpdate();
        }
        $raw = $query->first()?->value;
        $levels = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($levels) || $levels === []) {
            $this->fail('تنظیمات سطح عضویت در دسترس نیست.');
        }
        $thresholds = [];
        foreach ($levels as $name => $threshold) {
            if (filter_var($threshold, FILTER_VALIDATE_INT) === false || (int) $threshold < 0) {
                $this->fail('تنظیمات سطح عضویت معتبر نیست.');
            }
            $thresholds[$name] = (int) $threshold;
        }
        if (count(array_unique($thresholds)) !== count($thresholds)) {
            $this->fail('آستانه‌های سطح عضویت باید متفاوت باشند.');
        }
        asort($thresholds, SORT_NUMERIC);

        return $thresholds;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['membership' => $message]);
    }
}

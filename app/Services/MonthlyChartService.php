<?php

namespace App\Services;

use App\Models\ChartData;
use App\Models\Competition\Competition;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class MonthlyChartService
{
    public function refresh(): void
    {
        $now = now();
        $month = verta($now);
        $period = $month->format('Y-m');
        $label = $month->format('%B');
        $start = (clone $month)->startMonth()->toCarbon();

        $capacity = 0;
        $competitions = Competition::whereIn('status', ['2', '3', '4'])
            ->whereBetween('created_at', [$start, $now])
            ->select(['id', 'plans'])
            ->lazyById();

        foreach ($competitions as $competition) {
            $plan = json_decode($competition->plans ?? '', true);
            $value = $plan['capacity'] ?? 0;
            $capacity += is_numeric($value) ? (int) $value : 0;
        }

        $dataset = Order::whereIn('status', ['1', '2'])
            ->whereBetween('created_at', [$start, $now])
            ->count();

        DB::transaction(function () use ($capacity, $dataset, $period, $label, $start, $now) {
            foreach (['capacity' => $capacity, 'dataset' => $dataset] as $key => $value) {
                $row = ChartData::firstOrNew(['chart_id' => '1', 'key' => $key]);
                $history = json_decode($row->value ?? '[]', true, 512, JSON_THROW_ON_ERROR) ?? [];
                $legacyIsCurrent = $row->updated_at !== null
                    && $row->updated_at >= $start
                    && $row->updated_at <= $now;

                $row->value = json_encode(
                    self::updateHistory($history, $period, $label, $value, $legacyIsCurrent),
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                );
                $row->save();
            }
        });
    }

    /**
     * Keep the existing chart label/value contract and identify new entries by
     * Jalali year/month. Only adopt undated trailing entries if the row was
     * updated during the current month; older undated history is ambiguous.
     */
    public static function updateHistory(
        array $history,
        string $period,
        string $label,
        int $value,
        bool $legacyIsCurrent = false
    ): array {
        $history = array_values(array_filter(
            $history,
            static fn ($entry) => is_array($entry) && ($entry['period'] ?? null) !== $period
        ));

        while ($legacyIsCurrent && $history !== []) {
            $last = end($history);
            if (isset($last['period']) || ($last['month'] ?? null) !== $label) {
                break;
            }
            array_pop($history);
        }

        $history[] = ['month' => $label, 'value' => $value, 'period' => $period];

        return array_slice($history, -12);
    }
}

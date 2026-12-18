<?php

namespace Tests\Unit;

use App\Services\MonthlyChartService;
use PHPUnit\Framework\TestCase;

class MonthlyChartServiceTest extends TestCase
{
    public function test_repeated_refresh_replaces_the_current_period(): void
    {
        $history = [['month' => 'آبان', 'value' => 3, 'period' => '1405-08']];
        $history = MonthlyChartService::updateHistory($history, '1405-09', 'آذر', 7);
        $history = MonthlyChartService::updateHistory($history, '1405-09', 'آذر', 12);

        $this->assertSame([
            ['month' => 'آبان', 'value' => 3, 'period' => '1405-08'],
            ['month' => 'آذر', 'value' => 12, 'period' => '1405-09'],
        ], $history);
    }

    public function test_legacy_duplicates_are_replaced_without_guessing_older_years(): void
    {
        $history = [
            ['month' => 'آبان', 'value' => 3],
            ['month' => 'آذر', 'value' => 4],
            ['month' => 'آذر', 'value' => 5],
        ];

        $this->assertSame([
            ['month' => 'آبان', 'value' => 3],
            ['month' => 'آذر', 'value' => 12, 'period' => '1405-09'],
        ], MonthlyChartService::updateHistory($history, '1405-09', 'آذر', 12, true));

        $this->assertCount(4, MonthlyChartService::updateHistory($history, '1406-09', 'آذر', 12));
    }

    public function test_history_is_limited_to_twelve_entries_and_years_are_distinct(): void
    {
        $history = [['month' => 'آذر', 'value' => 1, 'period' => '1404-09']];
        for ($i = 1; $i <= 11; $i++) {
            $history[] = ['month' => 'month-'.$i, 'value' => $i, 'period' => 'old-'.$i];
        }

        $history = MonthlyChartService::updateHistory($history, '1405-09', 'آذر', 42);

        $this->assertCount(12, $history);
        $this->assertSame('old-1', $history[0]['period']);
        $this->assertSame('1405-09', $history[11]['period']);
        $this->assertSame(42, $history[11]['value']);
    }
}

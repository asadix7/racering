<?php

namespace Tests\Unit;

use App\Services\HeadToHeadResults;
use PHPUnit\Framework\TestCase;

class HeadToHeadResultsTest extends TestCase
{
    public function test_pair_records_combine_entries_across_competitions_and_only_recent_form_is_limited()
    {
        $match = fn ($home, $away, $winner) => (object) ['host_id' => $home, 'guest_id' => $away, 'winner' => $winner];
        $matches = [
            $match('a1', 'b1', 'a1'), $match('b1', 'a2', 'tie'), $match('b1', 'a2', 'b1'),
            $match('a1', 'a2', 'a2'), $match('a1', 'b1', null),
            ...array_fill(0, 12, $match('outside', 'a2', 'outside')),
        ];
        [$stats, $pairs] = (new HeadToHeadResults())->summarize(
            [10, 20, 30], ['a1' => 10, 'a2' => 10, 'b1' => 20], $matches
        );

        $this->assertSame(['W' => 1, 'D' => 1, 'L' => 1], $pairs[10][20]);
        $this->assertSame(['L' => 1, 'D' => 1, 'W' => 1], $pairs[20][10]);
        $this->assertSame(13, $stats[10]['L']);
        $this->assertSame(['W', 'D', ...array_fill(0, 8, 'L')], $stats[10]['recent']);
        $this->assertSame(['W' => 0, 'D' => 0, 'L' => 0, 'recent' => []], $stats[30]);
    }
}

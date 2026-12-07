<?php

namespace Tests\Unit;

use App\Models\Competition\Competition;
use App\Models\Competition\Elimination\Matches;
use Mockery;
use PHPUnit\Framework\TestCase;

class EliminationFinalMatchTest extends TestCase
{
    public function test_identifies_unmarked_legacy_final_after_third_place_match()
    {
        $final = new Matches();
        $final->step = 4;
        $final->host_id = 1;
        $final->guest_id = 2;
        $third = new Matches();
        $third->step = 3;
        $third->is_third_place = 1;
        $query = Mockery::mock();
        $query->shouldReceive('get')->once()->andReturn(collect([$third, $final]));
        $competition = $this->getMockBuilder(Competition::class)->onlyMethods(['matches'])->getMock();
        $competition->method('matches')->willReturn($query);

        $this->assertTrue($competition->isEliminationFinalMatch($final));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('finalMatchCases')]
    public function test_identifies_final_and_legacy_two_player_draws($final, $step, $host, $guest, $count, $expected)
    {
        $match = new Matches();
        $match->is_final = $final;
        $match->step = $step;
        $match->host_id = $host;
        $match->guest_id = $guest;

        $competition = $this->getMockBuilder(Competition::class)->onlyMethods(['matches'])->getMock();
        if (!$final && $host !== null && $guest !== null) {
            $query = Mockery::mock();
            $items = array_fill(0, $count, $match);
            if ($step !== 1) {
                $previous = new Matches(['step' => 1]);
                $previous->step = 1;
                $items[] = $previous;
            }
            $query->shouldReceive('get')->once()->andReturn(collect($items));
            $competition->method('matches')->willReturn($query);
        }

        $this->assertSame($expected, $competition->isEliminationFinalMatch($match));
    }

    public static function finalMatchCases(): array
    {
        return [
            'marked final' => [1, 3, 1, 2, 5, true],
            'legacy two-player final' => [0, 1, 1, 2, 1, true],
            'first round of larger bracket' => [0, 1, 1, 2, 3, false],
            'bye' => [0, 1, 1, null, 1, false],
            'later unmarked match' => [0, 2, 1, 2, 1, false],
        ];
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}

<?php

namespace Tests\Unit;

use App\Models\Competition\Competition;
use App\Models\Competition\Elimination\Matches;
use Mockery;
use PHPUnit\Framework\TestCase;

class ReopenAutoByesTest extends TestCase
{
    #[\PHPUnit\Framework\Attributes\DataProvider('byeTimes')]
    public function test_reopening_a_bye_only_clears_its_automatic_start_time($start, $expected)
    {
        $match = $this->getMockBuilder(Matches::class)->onlyMethods(['save'])->getMock();
        $match->start_at = $start;
        $match->end_at = '2026-11-23 10:00:00';
        $match->winner = 'player';
        $match->expects($this->once())->method('save')->willReturn(true);

        $query = Mockery::mock();
        $query->shouldReceive('where', 'whereNotNull', 'whereNull')->andReturnSelf();
        $query->shouldReceive('get')->once()->andReturn(collect([$match]));
        $competition = $this->getMockBuilder(Competition::class)
            ->onlyMethods(['matches', 'currentStep'])->getMock();
        $competition->method('matches')->willReturn($query);
        $competition->method('currentStep')->willReturn(1);

        $competition->reopenAutoByes();

        $this->assertSame($expected, $match->start_at);
        $this->assertNull($match->end_at);
        $this->assertNull($match->winner);
    }

    public static function byeTimes(): array
    {
        return [
            ['2026-11-23 10:00:00', null],
            ['2026-11-24 10:00:00', '2026-11-24 10:00:00'],
        ];
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}

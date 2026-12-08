<?php

namespace Tests\Unit;

use App\Competition\Commands\User\TournamentWithdrawalPolicyCommand;
use App\Competition\CompetitionStrategyFactory;
use App\Models\Competition\Competition;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

class TournamentWithdrawalDrawTest extends TestCase
{
    #[\PHPUnit\Framework\Attributes\DataProvider('competitionTypes')]
    public function test_withdrawal_does_not_draw_an_undrawn_competition($type)
    {
        $competition = $this->getMockBuilder(Competition::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['canShuffle'])
            ->getMock();
        $competition->type = $type;
        $competition->expects($this->never())->method('canShuffle');

        $command = (new ReflectionClass(TournamentWithdrawalPolicyCommand::class))->newInstanceWithoutConstructor();
        $method = new ReflectionMethod(TournamentWithdrawalPolicyCommand::class, 'ManageShuffleCompetition');
        $method->setAccessible(true);
        $method->invoke($command, $competition, false);
    }

    public static function competitionTypes(): array
    {
        return [
            [CompetitionStrategyFactory::ELIMINATION_TYPE_NUMBER],
            [CompetitionStrategyFactory::GROUP_TYPE_NUMBER],
            [CompetitionStrategyFactory::LEAGUE_TYPE_NUMBER],
        ];
    }
}

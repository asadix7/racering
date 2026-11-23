<?php

namespace Tests\Unit;

use App\Http\Controllers\Admin\CompetitionController;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class CompetitionRevisionDisplayTest extends TestCase
{
    public function test_review_values_ignore_empty_list_entries_and_platform_order()
    {
        $controller = (new \ReflectionClass(CompetitionController::class))->newInstanceWithoutConstructor();
        $normalize = new ReflectionMethod(CompetitionController::class, 'normalizeReviewValue');
        $normalize->setAccessible(true);

        $this->assertSame(['13', '20'], $normalize->invoke($controller, 'platforms', [20, '13']));
        $this->assertSame(['50000', '100000'], $normalize->invoke($controller, 'awards', ['50000', null, '100000', '']));
        $this->assertSame([], $normalize->invoke($controller, 'retryChances', [null]));
        $this->assertSame('0', $normalize->invoke($controller, 'is_private', false));
    }
}

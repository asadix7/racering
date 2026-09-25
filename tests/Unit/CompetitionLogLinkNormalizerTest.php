<?php

namespace Tests\Unit;

use App\Competition\CompetitionLogLinkNormalizer;
use PHPUnit\Framework\TestCase;

class CompetitionLogLinkNormalizerTest extends TestCase
{
    public function test_it_converts_stored_tournament_and_user_links_to_relative_urls(): void
    {
        $html = '<a href="https://ator.400s.ir/t/test-cup?tab=logs&amp;page=2#report">Cup</a>'
            . '<a href="http://ator.400s.ir/u/player-one">Player</a>'
            . '<a href="https://ator.400s.ir/@player-two">Player 2</a>';

        $this->assertSame(
            '<a href="/t/test-cup?tab=logs&amp;page=2#report">Cup</a>'
                . '<a href="/@player-one">Player</a>'
                . '<a href="/@player-two">Player 2</a>',
            CompetitionLogLinkNormalizer::normalize($html)
        );
    }

    public function test_it_leaves_external_and_already_relative_links_unchanged(): void
    {
        $html = '<a href="https://example.com/help">External</a>'
            . '<a href="/@player-one">Player</a>';

        $this->assertSame($html, CompetitionLogLinkNormalizer::normalize($html));
    }
}

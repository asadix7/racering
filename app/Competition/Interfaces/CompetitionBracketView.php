<?php

namespace App\Competition\Interfaces;

use App\Models\Competition\Competition;
use Illuminate\Database\Eloquent\Collection;

/**
 * Interface for competition strategies.
 *
 * This interface defines the methods required for implementing a competition strategy,
 * which include rendering views for both the competition setup and the individual matches.
 */

interface CompetitionBracketView
{
    /**
     * Renders the view for the matches within a competition.
     * This is typically used to display the matches associated with a particular competition strategy,
     * and may vary depending on the type of competition being managed (e.g., league, tournament).
     *
     * @param Competition $competition  competition Model.
     * @param array $params Parameters to pass to the match view, such as match details, competition state, etc.
     * @return string The HTML content for the matches view to be displayed.
     */
    public function renderBracketView(Competition $competition, Collection $matches, $params = []);
}

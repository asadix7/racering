<?php

namespace App\Services\Match;

use App\Competition\Commands\Traits\CompetitionMatchesTrait;
use App\Enums\CompetitionStatus;
use App\Models\MatchResultProposal;
use App\Models\Traits\MatchModelTrait;
use App\Notifications\Match\MatchResultAnswered;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Confirms what one player submitted and the other left unanswered until the stage deadline:
 * a start time (an hour before the stage ends) and a result (when it ends).
 */
class MatchDeadlineService
{
    use CompetitionMatchesTrait;

    public function __construct(private MatchResponseService $responses)
    {
    }

    /**
     * @return array<int, string> one line per confirmed (or, with $dryRun, confirmable) item
     */
    public function run(bool $dryRun = false): array
    {
        return array_merge($this->confirmTimes($dryRun), $this->confirmResults($dryRun));
    }

    private function confirmTimes(bool $dryRun): array
    {
        $done = [];
        foreach (array_column(config('app.competitionTypesSlug'), 'type_id') as $type) {
            $matches = $this->ListOfAllMatches($type)
                ->whereNull('start_at')
                ->whereNull('end_at')
                ->whereHas('competition', fn ($query) => $this->running($query))
                ->whereHas('matchTimeConversations', fn ($query) => $query->where('status', 0)->whereNotNull('start_at'))
                ->get();

            foreach ($matches as $match) {
                $this->guard($match, function () use ($match, $dryRun, &$done) {
                    if (!$this->responses->followsDeadlines($match->competition)) {
                        return;
                    }
                    $proposal = $this->responses->autoConfirmableTimeProposal($match);
                    if ($proposal && ($dryRun || $this->responses->confirmTime($match, $proposal))) {
                        $done[] = "time   competition={$match->competition_id} match={$match->id} start_at={$proposal->start_at}";
                    }
                });
            }
        }

        return $done;
    }

    private function confirmResults(bool $dryRun): array
    {
        $done = [];
        foreach ($this->matchesWithPendingResult() as $match) {
            $this->guard($match, function () use ($match, $dryRun, &$done) {
                $competition = $match->competition;
                if (!$this->responses->followsDeadlines($competition)) {
                    return;
                }
                $proposal = $this->responses->autoConfirmableResultProposal($match);
                if (!$proposal || (!$dryRun && !$this->responses->confirmResult($match, $proposal))) {
                    return;
                }
                $done[] = "result competition={$match->competition_id} match={$match->id} score={$proposal->host_score}-{$proposal->guest_score} winner={$proposal->winner}";
                if (!$dryRun) {
                    optional($proposal->user)->notify(new MatchResultAnswered($competition, $match, true, '', true));
                }
            });
        }

        return $done;
    }

    // Oldest stage first, so ranks are applied in the order the matches were due
    private function matchesWithPendingResult(): Collection
    {
        $matches = collect();
        foreach (array_column(config('app.competitionTypesSlug'), 'type_id') as $type) {
            $matches = $matches->concat(
                $this->ListOfAllMatches($type)
                    ->whereNull('end_at')
                    ->whereHas('competition', fn ($query) => $this->running($query))
                    ->whereHas('resultProposals', fn ($query) => $query->where('status', MatchResultProposal::PENDING))
                    ->get()
            );
        }

        return $matches->sortBy(function ($match) {
            /** @var MatchModelTrait $match */
            $deadline = $match->getEndTime();

            return $deadline ? Carbon::parse($deadline)->timestamp : PHP_INT_MAX;
        })->values();
    }

    private function running($query)
    {
        return $query->whereNotIn('status', [CompetitionStatus::FINISHED, CompetitionStatus::CANCELED]);
    }

    // One broken match must not stop the others
    private function guard($match, callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $e) {
            Log::error('Match auto-confirm failed', [
                'competition_id' => $match->competition_id,
                'match_id'       => $match->id,
                'message'        => $e->getMessage(),
            ]);
        }
    }
}

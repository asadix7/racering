<?php

namespace Tests\Feature;

use App\Enums\CompetitionStatus;
use App\Events\Competition\CompetitionUpdated;
use App\Jobs\UpdateCompetitionStatusJob;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Tests\Characterization\Concerns\MoneyFixtures;
use Tests\TestCase;

class CompetitionStatusJobTest extends TestCase
{
    use DatabaseTransactions;
    use MoneyFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMoney();
        Event::fake([CompetitionUpdated::class]);
    }

    public function test_drafts_and_unscheduled_competitions_are_not_advanced(): void
    {
        $owner = $this->user('status-owner');
        $draft = $this->competition('status-draft', $owner, [
            'status' => CompetitionStatus::DRAFT, 'publish' => 0, 'start_at' => null,
        ]);
        $datedDraft = $this->competition('status-dated-draft', $owner, [
            'status' => CompetitionStatus::DRAFT, 'publish' => 0, 'start_at' => now()->addDay(),
        ]);
        $unpublished = $this->competition('status-unpublished', $owner, [
            'status' => CompetitionStatus::SIGNING_UP, 'publish' => 0, 'start_at' => now()->subDay(),
        ]);
        $unscheduled = $this->competition('status-unscheduled', $owner, [
            'status' => CompetitionStatus::SIGNING_UP, 'start_at' => null,
        ]);

        (new UpdateCompetitionStatusJob())->handle();

        $this->assertSame(CompetitionStatus::DRAFT, (int) $draft->fresh()->status);
        $this->assertSame(CompetitionStatus::DRAFT, (int) $datedDraft->fresh()->status);
        $this->assertSame(CompetitionStatus::SIGNING_UP, (int) $unpublished->fresh()->status);
        $this->assertSame(CompetitionStatus::SIGNING_UP, (int) $unscheduled->fresh()->status);
    }

    public function test_scheduled_and_terminal_competitions_keep_existing_lifecycle_rules(): void
    {
        $owner = $this->user('status-owner');
        $future = $this->competition('status-future', $owner, [
            'status' => CompetitionStatus::BREAK_TIME, 'start_at' => now()->addDay(),
        ]);
        $started = $this->competition('status-started', $owner, [
            'start_at' => now()->subDay(),
        ]);
        $ended = $this->competition('status-ended', $owner, [
            'start_at' => now()->subDays(2), 'end_at' => now()->subDay(),
        ]);
        $canceled = $this->competition('status-canceled', $owner, [
            'status' => CompetitionStatus::CANCELED,
        ]);
        $finished = $this->competition('status-finished', $owner, [
            'status' => CompetitionStatus::FINISHED,
        ]);

        (new UpdateCompetitionStatusJob())->handle();

        $this->assertSame(CompetitionStatus::SIGNING_UP, (int) $future->fresh()->status);
        $this->assertSame(CompetitionStatus::BREAK_TIME, (int) $started->fresh()->status);
        $this->assertSame(CompetitionStatus::FINISHED, (int) $ended->fresh()->status);
        $this->assertSame(CompetitionStatus::CANCELED, (int) $canceled->fresh()->status);
        $this->assertSame(CompetitionStatus::FINISHED, (int) $finished->fresh()->status);
    }
}

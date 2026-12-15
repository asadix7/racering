<?php

namespace Tests\Feature;

use App\Enums\CompetitionStatus;
use App\Models\Competition\Competition;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Elimination\MatchesDeadLine;
use App\Models\CompetitionAdmin;
use App\Models\Enums\CompetitionApprovalStatus;
use App\Models\Game;
use App\Models\MatchResultProposal;
use App\Models\MatchTimeConversation;
use App\Models\Participant;
use App\Models\User;
use App\Notifications\Match\MatchResultAnswered;
use App\Services\Match\MatchDeadlineService;
use App\Services\Match\MatchResponseService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Stage deadlines: a one-sided time (an hour before the end) or result (at the end) is confirmed on its own;
 * when nobody acted the organizer is asked. Runs against the configured database inside a rolled-back transaction.
 */
class MatchDeadlineTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;
    private User $host;
    private User $guest;
    private Competition $competition;
    private Matches $match;
    private Carbon $deadline;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Carbon::setTestNow(Carbon::parse('2030-01-10 12:00:00'));

        $this->deadline    = now()->addDay();
        $this->owner       = $this->makeUser();
        $this->host        = $this->makeUser();
        $this->guest       = $this->makeUser();
        $this->competition = $this->makeCompetition($this->owner);
        $this->match       = $this->makeMatch();
        $this->setStepDeadline(1, $this->deadline);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ── results ─────────────────────────────────────────────────

    public function test_an_unanswered_result_is_confirmed_when_the_stage_ends()
    {
        $proposal = $this->proposeResult($this->host);

        $this->travelToDeadline(-1);
        $this->confirm();
        $this->assertNull($this->match->fresh()->end_at);

        $this->travelToDeadline(1);
        $this->confirm();

        $match = $this->match->fresh();
        $this->assertNotNull($match->end_at);
        $this->assertSame($match->host_id, $match->winner);
        $this->assertSame(MatchResultProposal::ACCEPTED, (int) $proposal->fresh()->status);
        $this->assertNull($proposal->fresh()->responder_id);
        Notification::assertSentTo($this->host, MatchResultAnswered::class);
    }

    public function test_running_again_does_not_apply_the_rank_twice()
    {
        $this->proposeResult($this->host);
        $this->travelToDeadline(1);
        $this->confirm();
        $rank = $this->host->fresh()->rank;

        $this->confirm();

        $this->assertEquals($rank, $this->host->fresh()->rank);
        Notification::assertSentToTimes($this->host, MatchResultAnswered::class, 1);
    }

    public function test_a_rejected_result_is_left_to_the_complaint()
    {
        $this->proposeResult($this->host, ['status' => MatchResultProposal::REJECTED, 'responder_id' => $this->guest->id]);
        $this->travelToDeadline(1);
        $this->confirm();

        $this->assertNull($this->match->fresh()->end_at);
        $this->assertNull($this->popups($this->owner)['organizerResultTask']);
    }

    public function test_a_result_sent_after_the_deadline_waits_for_the_opponent()
    {
        $this->travelToDeadline(5);
        $this->proposeResult($this->host);
        $this->travelToDeadline(60);
        $this->confirm();

        $this->assertNull($this->match->fresh()->end_at);
        $this->assertNull($this->popups($this->owner)['organizerResultTask']);
    }

    public function test_the_organizer_is_asked_for_a_result_nobody_submitted()
    {
        $this->travelToDeadline(-1);
        $this->assertNull($this->popups($this->owner)['organizerResultTask']);

        $this->travelToDeadline(1);
        $task = $this->popups($this->owner)['organizerResultTask'];

        $this->assertSame((string) $this->match->id, $task['matchId']);
        $this->assertStringContainsString('open=result', $task['matchesUrl']);
        $this->assertNull($this->popups($this->host)['organizerResultTask']);
    }

    public function test_only_admins_with_the_permission_get_the_popups()
    {
        $result = $this->makeAdmin(['set_result']);
        $other  = $this->makeAdmin(['gallery']);
        $this->travelToDeadline(1);

        $this->assertNotNull($this->popups($result)['organizerResultTask']);
        $this->assertNull($this->popups($result)['organizerTask']);
        $this->assertNull($this->popups($other)['organizerResultTask']);
    }

    public function test_the_organizer_can_record_an_overdue_result_without_a_match_time()
    {
        $this->actingAs($this->owner);
        $this->assertFalse($this->match->fresh()->canSetResult());

        $this->travelToDeadline(1);

        $this->assertTrue($this->match->fresh()->canSetResult());
        $this->actingAs($this->host);
        $this->competition = $this->competition->fresh();
        $this->assertFalse($this->match->fresh()->canSetResult());
    }

    // ── times ───────────────────────────────────────────────────

    public function test_a_one_sided_time_is_confirmed_an_hour_before_the_end()
    {
        $time     = now()->addHours(5);
        $proposal = $this->proposeTime($this->host, $time);

        $this->travelToDeadline(-61);
        $this->confirm();
        $this->assertNull($this->match->fresh()->start_at);

        $this->travelToDeadline(-60);
        $this->confirm();

        $this->assertSame($time->toDateTimeString(), Carbon::parse($this->match->fresh()->start_at)->toDateTimeString());
        $this->assertSame(1, (int) $proposal->fresh()->status);
    }

    public function test_two_different_proposals_go_to_the_organizer()
    {
        $this->proposeTime($this->host, now()->addHours(5));
        $this->proposeTime($this->guest, now()->addHours(6));
        $this->travelToDeadline(-30);
        $this->confirm();

        $this->assertNull($this->match->fresh()->start_at);
        $task = $this->popups($this->owner)['organizerTask'];
        $this->assertSame('disagreed', $task['reason']);
        $this->assertStringContainsString('open=time', $task['matchesUrl']);
    }

    public function test_no_proposal_goes_to_the_organizer_in_the_last_hour()
    {
        $this->travelToDeadline(-61);
        $this->assertNull($this->popups($this->owner)['organizerTask']);

        $this->travelToDeadline(-59);
        $this->assertSame('none', $this->popups($this->owner)['organizerTask']['reason']);
    }

    public function test_a_proposal_made_in_the_last_hour_or_for_after_the_end_is_not_confirmed()
    {
        $this->proposeTime($this->host, $this->deadline->copy()->addHour());
        $this->travelToDeadline(-30);
        $this->confirm();
        $this->assertNull($this->match->fresh()->start_at);
        $this->assertSame('unconfirmed', $this->popups($this->owner)['organizerTask']['reason']);

        MatchTimeConversation::query()->where('matchable_id', $this->match->id)->delete();
        $this->proposeTime($this->host, now()->addMinutes(10));
        $this->confirm();
        $this->assertNull($this->match->fresh()->start_at);
    }

    public function test_dry_run_changes_nothing()
    {
        $this->proposeTime($this->host, now()->addHours(5));
        $this->travelToDeadline(-30);

        $lines = app(MatchDeadlineService::class)->run(true);

        $this->assertNotEmpty(array_filter($lines, fn ($line) => str_contains($line, (string) $this->match->id)));
        $this->assertNull($this->match->fresh()->start_at);
    }

    public function test_offline_and_cancelled_competitions_are_left_alone()
    {
        $this->proposeResult($this->host);
        $this->travelToDeadline(1);

        foreach ([['is_online' => 0], ['is_online' => 1, 'status' => CompetitionStatus::CANCELED]] as $change) {
            $this->competition->forceFill($change)->saveQuietly();
            $this->confirm();
            $this->assertNull($this->match->fresh()->end_at);
            $this->assertNull($this->popups($this->owner)['organizerResultTask']);
        }
    }

    // ── polymorphic time proposal identifiers ───────────────────

    public function test_elimination_time_proposal_preserves_the_complete_uuid()
    {
        $match = $this->makeMatch(['id' => 'a1234567-89ab-4cde-8f01-23456789abcd']);
        $this->assertTimeProposalIdentifierRoundTrips($match);
    }

    public function test_numeric_match_time_proposals_preserve_the_identifier_and_type()
    {
        $week = $this->competition->LeagueWeeks()->create(['week' => 1]);
        $group = $this->competition->CompetitionGroups()->create([
            'group_name' => 'Identifier test',
            'competition_id' => $this->competition->id,
        ]);
        // Same numeric ID in separate tables: the morph type must isolate them.
        $id = 987654;
        $attributes = [
            'id' => $id,
            'competition_id' => $this->competition->id,
            'host_id' => $this->match->host_id,
            'guest_id' => $this->match->guest_id,
        ];
        $league = \\App\\Models\\Competition\\Leauge\\LeagueMatch::forceCreate($attributes + ['league_weeks_id' => $week->id]);
        $groupMatch = \\App\\Models\\Competition\\Grouping\\GroupMatch::forceCreate($attributes + ['group_competition_id' => $group->id]);

        $leagueProposal = $this->assertTimeProposalIdentifierRoundTrips($league);
        $groupProposal = $this->assertTimeProposalIdentifierRoundTrips($groupMatch);

        $this->assertSame([$leagueProposal->id], $league->matchTimeConversations()->pluck('id')->all());
        $this->assertSame([$groupProposal->id], $groupMatch->matchTimeConversations()->pluck('id')->all());
    }

    private function assertTimeProposalIdentifierRoundTrips($match): MatchTimeConversation
    {
        $proposal = $match->matchTimeConversations()->create([
            'participant_id' => $match->host_id,
            'user_id' => $this->host->id,
            'start_at' => now()->addHour()->toDateTimeString(),
            'status' => 0,
        ])->fresh();

        $this->assertSame((string) $match->getKey(), (string) $proposal->matchable_id);
        $this->assertSame($match->getMorphClass(), $proposal->matchable_type);
        $this->assertTrue($match->matchTimeConversations()->whereKey($proposal->id)->exists());
        $this->assertTrue($proposal->matchable?->is($match) ?? false);
        $this->assertTrue($match->getMatchTimeConversation()->whereKey($proposal->id)->exists());

        return $proposal;
    }

    // ── stage deadlines ─────────────────────────────────────────

    public function test_each_elimination_step_has_its_own_deadline()
    {
        $final      = $this->makeMatch(['step' => 3]);
        $thirdPlace = $this->makeMatch(['step' => 2, 'is_third_place' => 1]);
        $this->setStepDeadline(3, $this->deadline->copy()->addWeek());

        $this->assertSame($this->deadline->toDateTimeString(), Carbon::parse($this->match->fresh()->getEndTime())->toDateTimeString());
        $this->assertSame($final->getEndTime(), $thirdPlace->getEndTime());
        $this->assertNull($this->makeMatch(['step' => 5])->getEndTime());
    }

    public function test_setting_a_league_week_deadline_does_not_schedule_its_matches()
    {
        $this->competition->forceFill(['type' => 2, 'start_at' => now()->subDay()])->saveQuietly();
        $week  = $this->competition->LeagueWeeks()->create(['week' => 1]);
        $match = \App\Models\Competition\Leauge\LeagueMatch::forceCreate([
            'competition_id'  => $this->competition->id,
            'league_weeks_id' => $week->id,
            'host_id'         => $this->match->host_id,
            'guest_id'        => $this->match->guest_id,
        ]);

        $this->actingAs($this->owner)->postJson(route('dashboard.competitions.action', $this->competition->id), [
            'action' => 'set-time', 'match_id' => 'set-time-grouping', 'WeekId' => $week->id,
            'start_at' => $this->deadline->timestamp,
        ])->assertJson(['ok' => true]);

        $this->assertNotNull($week->fresh()->end_at);
        $this->assertNull($match->fresh()->start_at);
    }

    public function test_a_group_competition_in_its_knockout_phase_stores_the_deadline_per_step()
    {
        $this->competition->forceFill(['type' => 3, 'step' => 1, 'start_at' => now()->subDay()])->saveQuietly();
        $end = $this->deadline->copy()->addDays(2);

        $this->actingAs($this->owner)->postJson(route('dashboard.competitions.action', $this->competition->id), [
            'action' => 'set-time', 'match_id' => 'set-time-grouping', 'start_at' => $end->timestamp,
        ])->assertJson(['ok' => true]);

        $this->assertSame($end->toDateTimeString(), Carbon::parse($this->match->fresh()->getEndTime())->toDateTimeString());
    }

    public function test_only_the_organizer_may_schedule_past_the_deadline()
    {
        $this->travelToDeadline(1);
        $payload = ['action' => 'set-match-time', 'match_id' => $this->match->id,
                    'participantId' => $this->match->host_id, 'start_at' => now()->addHours(2)->timestamp];
        $url = route('dashboard.competitions.action', $this->competition->id);

        $this->actingAs($this->host)->postJson(route('dashboard.matches.action', $this->competition->id), $payload)
            ->assertJson(['ok' => false]);
        $this->competition = $this->competition->fresh();
        $this->actingAs($this->owner)->postJson($url, $payload)->assertJson(['ok' => true]);

        $this->assertNotNull($this->match->fresh()->start_at);
    }

    // ── popup order ─────────────────────────────────────────────

    public function test_the_next_league_week_is_not_asked_about_before_the_current_one_is_over()
    {
        $this->competition->forceFill(['type' => 2])->saveQuietly();
        $this->match->delete();
        $first  = $this->competition->LeagueWeeks()->create(['week' => 1, 'end_at' => $this->deadline]);
        $second = $this->competition->LeagueWeeks()->create(['week' => 2, 'end_at' => $this->deadline->copy()->addWeek()]);
        $make   = fn ($week) => \App\Models\Competition\Leauge\LeagueMatch::forceCreate([
            'competition_id'  => $this->competition->id,
            'league_weeks_id' => $week->id,
            'host_id'         => $this->match->host_id,
            'guest_id'        => $this->match->guest_id,
        ]);
        $later   = $make($second);
        $current = $make($first);

        $task = $this->popups($this->host)['timeTask'];
        $this->assertSame((string) $current->id, $task['matchId']);
        $this->assertSame(1, $task['count']);

        $current->forceFill(['end_at' => now()])->save();
        $this->assertSame((string) $later->id, $this->popups($this->host)['timeTask']['matchId']);
    }

    public function test_an_expired_league_week_does_not_hold_back_the_next_one()
    {
        $this->competition->forceFill(['type' => 2])->saveQuietly();
        $this->match->delete();
        $first  = $this->competition->LeagueWeeks()->create(['week' => 1, 'end_at' => now()->subHour()]);
        $second = $this->competition->LeagueWeeks()->create(['week' => 2, 'end_at' => $this->deadline]);
        foreach ([$first, $second] as $week) {
            \App\Models\Competition\Leauge\LeagueMatch::forceCreate([
                'competition_id'  => $this->competition->id,
                'league_weeks_id' => $week->id,
                'host_id'         => $this->match->host_id,
                'guest_id'        => $this->match->guest_id,
            ]);
        }

        $this->assertSame(2, $this->popups($this->host)['timeTask']['count']);
    }

    public function test_the_next_group_match_waits_for_the_scheduled_one_to_have_a_result()
    {
        $this->competition->forceFill(['type' => 3])->saveQuietly();
        $this->match->delete();
        $group = $this->competition->CompetitionGroups()->create(['group_name' => 'A', 'competition_id' => $this->competition->id]);
        $make  = fn (array $attributes = []) => \App\Models\Competition\Grouping\GroupMatch::forceCreate($attributes + [
            'competition_id'       => $this->competition->id,
            'group_competition_id' => $group->id,
            'host_id'              => $this->match->host_id,
            'guest_id'             => $this->match->guest_id,
        ]);
        $scheduled = $make(['start_at' => now()->addHour()]);
        $next      = $make();

        $this->assertNull($this->popups($this->host)['timeTask']);

        $scheduled->forceFill(['end_at' => now()])->save();
        $this->assertSame((string) $next->id, $this->popups($this->host)['timeTask']['matchId']);
    }

    // ── helpers ─────────────────────────────────────────────────

    private function confirm(): void
    {
        app(MatchDeadlineService::class)->run();
    }

    private function popups(User $user): array
    {
        $this->actingAs($user);

        return app(MatchResponseService::class)->pendingActions($user);
    }

    private function travelToDeadline(int $minutes): void
    {
        Carbon::setTestNow($this->deadline->copy()->addMinutes($minutes));
    }

    private function setStepDeadline(int $step, Carbon $end): void
    {
        MatchesDeadLine::query()->create(['competition_id' => $this->competition->id, 'step' => $step, 'end_at' => $end]);
    }

    private function makeMatch(array $attributes = []): Matches
    {
        $participant = fn (User $user) => Participant::query()->firstOrCreate([
            'competition_id' => $this->competition->id, 'participant_type' => morphName(User::class), 'participant_id' => $user->id,
        ])->id;

        $match = Matches::forceCreate($attributes + [
            'competition_id' => $this->competition->id,
            'step'           => 1,
            'host_id'        => $participant($this->host),
            'guest_id'       => $participant($this->guest),
        ]);

        return $match->fresh();
    }

    private function proposeResult(User $user, array $attributes = []): MatchResultProposal
    {
        $proposal = new MatchResultProposal($attributes + [
            'competition_id' => $this->competition->id,
            'user_id'        => $user->id,
            'host_score'     => 2,
            'guest_score'    => 0,
            'winner'         => 'host',
            'status'         => MatchResultProposal::PENDING,
        ]);
        $this->match->resultProposals()->save($proposal);

        return $proposal;
    }

    private function proposeTime(User $user, Carbon $time): MatchTimeConversation
    {
        $conversation = new MatchTimeConversation([
            'participant_id' => $user->id === $this->host->id ? $this->match->host_id : $this->match->guest_id,
            'user_id'        => $user->id,
            'start_at'       => $time->toDateTimeString(),
            'status'         => 0,
        ]);
        $this->match->matchTimeConversations()->save($conversation);

        return $conversation;
    }

    private function makeUser(): User
    {
        return User::forceCreate([
            'username'    => 'dl' . Str::lower(Str::random(10)),
            'displayName' => 'کاربر تست',
            'email'       => Str::random(12) . '@example.test',
            'password'    => bcrypt(Str::random(16)),
            'socials'     => '[]',
            'code_melli'  => '',
            'cart_number' => '',
            'inactive'    => 0,
            'is_VIP'      => 0,
            'type'        => 2,
        ])->fresh();
    }

    private function makeAdmin(array $permissions): User
    {
        $user = $this->makeUser();
        $this->competition->competitionAdmins()->create([
            'user_id'     => $user->id,
            'inviter_id'  => $this->owner->id,
            'permissions' => $permissions,
            'status'      => CompetitionAdmin::STATUS_ACCEPTED,
        ]);

        return $user;
    }

    private function makeCompetition(User $owner): Competition
    {
        return Competition::forceCreate([
            'user_id'         => $owner->id,
            'game_id'         => Game::query()->value('id'),
            'title'           => 'مسابقه تست مهلت',
            'slug'            => 'deadline-test-' . Str::lower(Str::random(8)),
            'type'            => 1,
            'publish'         => 1,
            'is_online'       => 1,
            'is_public'       => 1,
            'is_team'         => 0,
            'want_send_sms'   => 0,
            'status'          => CompetitionStatus::IN_PROGRESS,
            'capacity'        => 8,
            'approval_status' => CompetitionApprovalStatus::PENDING,
            'start_at'        => now()->subDay(),
        ]);
    }
}

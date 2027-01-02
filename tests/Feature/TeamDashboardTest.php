<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamDashboardTest extends TestCase
{
    use DatabaseTransactions;

    private string $originalPublic;
    private string $temporaryPublic;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalPublic = public_path();
        $this->temporaryPublic = sys_get_temp_dir().'/atorit-dashboard-'.Str::uuid();
        File::ensureDirectoryExists($this->temporaryPublic.'/build-modern');
        // Preserve the entire existing public surface for real error pages.
        // Only the modern build is replaced by an isolated fixture.
        foreach (File::glob($this->originalPublic.'/*') as $entry) {
            if (basename($entry) !== 'build-modern') {
                symlink($entry, $this->temporaryPublic.'/'.basename($entry));
            }
        }
        app()->usePublicPath($this->temporaryPublic);
        File::put($this->temporaryPublic.'/build-modern/manifest.json', json_encode([
            'src/app.js' => ['file' => 'assets/app-test.js', 'src' => 'src/app.js', 'isEntry' => true, 'css' => ['assets/app-test.css']],
        ], JSON_THROW_ON_ERROR));
        config(['teams.dashboard_enabled' => true]);
    }

    protected function tearDown(): void
    {
        app()->usePublicPath($this->originalPublic);
        // Unlink explicitly: never recurse into the original public tree.
        foreach (File::glob($this->temporaryPublic.'/*') as $entry) {
            if (is_link($entry)) {
                unlink($entry);
            }
        }
        File::deleteDirectory($this->temporaryPublic);
        parent::tearDown();
    }



    public function test_recommendations_respect_visibility_membership_and_personalization(): void
    {
        config(['teams.public_enabled'=>true]);
        $actor = User::findOrFail(Seeded::MEMBER_ID);
        $owner = User::findOrFail(Seeded::VERIFIED_ID);
        $game = \App\Models\Game::factory()->teamsEnabled()->create();
        $otherGame = \App\Models\Game::factory()->teamsEnabled()->create();
        $actor->meta()->updateOrCreate(['key'=>'favorite_games'],['value'=>json_encode([$game->id])]);
        $actor->meta()->updateOrCreate(['key'=>'Game_Rank_'.$game->id],['value'=>'0']);
        $make = fn ($attributes=[]) => Team::factory()->for($owner,'owner')->for($game)->create($attributes + ['membership_mode'=>'open']);
        $preferred = $make(['name'=>'Recommendation eligible']);
        $followed = $make(['name'=>'Recommendation followed']);
        $followed->likes()->create(['user_id'=>$actor->id,'action'=>'follow','value'=>1]);
        $invite = $make(['membership_mode'=>'invite']);
        $suspended = $make(['lifecycle_status'=>'suspended']);
        $restricted = $make(['membership_conditions'=>json_encode(['min_rank'=>100])]);
        $owned = Team::factory()->for($actor,'owner')->for($game)->create(['membership_mode'=>'open']);
        $joined = Team::factory()->for($owner,'owner')->for($otherGame,'game')->create(['membership_mode'=>'open']);
        $joined->members()->attach($actor->id,['game_id'=>$otherGame->id]);
        $sameGame = Team::factory()->for($owner,'owner')->for($otherGame,'game')->create(['membership_mode'=>'open']);
        $disabledGame = \App\Models\Game::factory()->create(['teams_enabled'=>false]);
        $disabled = Team::factory()->for($owner,'owner')->for($disabledGame,'game')->create(['membership_mode'=>'open']);
        $engine = app(\App\Services\Team\TeamRecommendations::class);
        $results = $engine->read($actor,12);
        $ids = $results->pluck('team.id')->all();
        $this->assertContains($preferred->id,$ids);
        $this->assertContains($followed->id,$ids);
        foreach ([$suspended,$owned,$joined,$disabled] as $excluded) {
            $this->assertNotContains($excluded->id,$ids);
        }
        foreach ([$invite,$restricted,$sameGame] as $discovery) {
            $item = $results->first(fn ($item) => $item['team']->id === $discovery->id);
            $this->assertNotNull($item);
            $this->assertFalse($item['joinable']);
        }
        $this->assertTrue($results->first()['joinable']);
        $this->assertSame($followed->id,$results->first()['team']->id);
        $this->assertContains('favorite_game',$results->first()['reasons']);
        $this->assertContains('followed_team',$results->first()['reasons']);
        $this->assertCount(1,$engine->read($actor,1));
        foreach ([[],['X-Team-Fragment'=>'1'],['X-Async-Fragment'=>'1']] as $headers) {
            $this->actingAs($actor)->get(route('dashboard.teams.index'),$headers)->assertOk()
                ->assertSee('data-team-recommendations',false)->assertSee($followed->name);
            $this->get(route('dashboard.teams.index',['q'=>'no-match']),$headers)->assertOk()
                ->assertDontSee('data-team-recommendations',false);
        }
        $this->get(route('teams.public.index'))->assertOk()
            ->assertSee('data-team-recommendations',false);
        $this->get(route('teams.public.index'),['X-Async-Fragment'=>'1'])->assertOk()
            ->assertDontSee('data-team-recommendations',false);
        $this->assertDatabaseMissing('team_memberships',['team_id'=>$followed->id,'user_id'=>$actor->id]);
        $preferred->forceFill(['membership_mode'=>'invite'])->saveQuietly();
        $followed->forceFill(['membership_mode'=>'invite'])->saveQuietly();
        $fallback = $engine->read($actor,12);
        $this->assertNotEmpty($fallback);
        $this->assertFalse($fallback->first(fn ($item) => $item['team']->id === $followed->id)['joinable']);
        $this->get(route('dashboard.teams.index'))->assertOk()
            ->assertSee('پیشنهاد کشف تیم')->assertSee('فقط دعوت');
        config(['teams.public_enabled'=>false]);
        $this->assertTrue($engine->read($actor)->isEmpty());
    }

    public function test_dashboard_filters_keep_team_scope_and_accept_empty_controls(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $owned = Team::factory()->for($owner,'owner')->create(['name'=>'Filter owned alpha']);
        $joined = Team::factory()->for($other,'owner')->create(['name'=>'Filter joined beta']);
        $foreign = Team::factory()->for($other,'owner')->create(['name'=>'Filter foreign gamma']);
        $joined->members()->attach($owner->id,['game_id'=>$joined->game_id,'captain_priority'=>1]);
        $url = route('dashboard.teams.index');
        foreach ([[],['X-Async-Fragment'=>'1'],['X-Team-Fragment'=>'1']] as $headers) {
            $this->actingAs($owner)->get($url.'?q=&game=&role=',$headers)->assertOk()
                ->assertViewHas('owned',fn ($p)=>$p->total()===1)
                ->assertViewHas('joined',fn ($p)=>$p->total()===1)
                ->assertDontSee($foreign->name);
            $this->get($url.'?role=captain',$headers)->assertOk()
                ->assertViewHas('owned',fn ($p)=>$p->total()===0)
                ->assertViewHas('joined',fn ($p)=>$p->total()===1)
                ->assertViewHas('ownedTotal',1);
            $this->get($url.'?role=owner&game='.$owned->game_id,$headers)->assertOk()
                ->assertViewHas('owned',fn ($p)=>$p->total()===1)
                ->assertViewHas('joined',fn ($p)=>$p->total()===0);
            $this->get($url.'?team='.$foreign->public_id.'&member_q=a',$headers)->assertNotFound();
        }
        foreach (['game[]=1','role[]=owner','member_q[]=x','member_role=invalid','member_sort=invalid'] as $query) {
            $this->get($url.'?'.$query)->assertNotFound();
        }
    }

    public function test_roster_filters_preserve_counts_and_management_permissions(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $captain = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($owner,'owner')->create();
        $team->members()->attach($member->id,['game_id'=>$team->game_id]);
        $team->members()->attach($captain->id,['game_id'=>$team->game_id,'captain_priority'=>1]);
        $dashboard = route('dashboard.teams.index',['team'=>$team->public_id,'section'=>'members']);
        $management = route('dashboard.teams.membership.index',['team'=>$team->public_id]);
        $this->actingAs($owner);
        foreach ([[],['X-Async-Fragment'=>'1']] as $headers) {
            foreach ([$dashboard,$management] as $url) {
                $this->get($url.'&member_role=captain&member_q=&member_sort=name',$headers)->assertOk()
                    ->assertViewHas('rosterTotal',2)
                    ->assertViewHas('members',fn ($p)=>$p->total()===1 && $p->first()->username===$captain->username)
                    ->assertSee('data-dashboard-filter',false);
                $this->get($url.'&member_role=member',$headers)->assertOk()
                    ->assertViewHas('members',fn ($p)=>$p->total()===1 && $p->first()->username===$member->username);
                $this->get($url.'&member_q=zz-no-match-zz',$headers)->assertOk()
                    ->assertViewHas('rosterTotal',2)
                    ->assertViewHas('members',fn ($p)=>$p->total()===0);
            }
            $this->get($management.'&member_role=member',$headers)->assertOk()
                ->assertSee('remove-member-'.$member->id,false);
        }
        $this->actingAs($member)->get($management.'&member_role=captain')->assertOk()
            ->assertViewHas('canManage',false)
            ->assertDontSee('data-dashboard-filter',false);
        $this->assertDatabaseHas('team_memberships',['team_id'=>$team->id,'user_id'=>$member->id]);
    }


    public function test_team_calendar_is_bounded_and_scoped_to_registered_teams(): void
    {
        $owner = User::findOrFail(Seeded::MEMBER_ID);
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $game = \App\Models\Game::findOrFail(Seeded::GAME_ID);
        $team = Team::factory()->for($owner,'owner')->for($game)->create();
        $foreign = Team::factory()->for($other,'owner')->for($game)->create();
        $event = \App\Models\Competition\Competition::findOrFail(Seeded::COMPETITION_OPEN);
        $event->forceFill(['game_id'=>$game->id,'is_team'=>1,'is_fake'=>0,'publish'=>1,'approval_status'=>1,
            'status'=>1,'start_at'=>'2027-01-03 15:00:00','end_at'=>null])->saveQuietly();
        $event->participants()->create(['participant_type'=>$team->getMorphClass(),'participant_id'=>$team->id,'status'=>1,'quota'=>1]);
        $hidden = \App\Models\Competition\Competition::findOrFail(Seeded::COMPETITION_PRIVATE);
        $hidden->forceFill(['game_id'=>$game->id,'is_team'=>1,'is_fake'=>0,'publish'=>1,'approval_status'=>1,
            'status'=>1,'start_at'=>'2027-01-03 16:00:00','end_at'=>null])->saveQuietly();
        $hidden->participants()->create(['participant_type'=>$foreign->getMorphClass(),'participant_id'=>$foreign->id,'status'=>1,'quota'=>1]);
        $url = route('dashboard.teams.competitions.index');
        foreach ([[],['X-Async-Fragment'=>'1']] as $headers) {
            $this->actingAs($owner)->get($url.'?calendar=week&date=2027-01-03',$headers)->assertOk()
                ->assertViewHas('calendar',fn ($c)=>count($c['days'])===7 && $c['days'][0]['date']==='2027-01-02'
                    && collect($c['days'])->flatMap(fn ($d)=>$d['events'])->contains(fn ($e)=>$e['competition_id']===$event->id)
                    && !collect($c['days'])->flatMap(fn ($d)=>$d['events'])->contains(fn ($e)=>$e['competition_id']===$hidden->id))
                ->assertSee('data-team-calendar',false)
                ->assertSee('data-calendar-day="2027-01-03"',false)
                ->assertSee('ui-calendar-agenda',false)
                ->assertSee('data-selected-date=',false)
                ->assertSee('ui-calendar-number',false)
                ->assertSee('ui-calendar-empty',false);
            $this->get($url.'?calendar=month&date=2027-01-03',$headers)->assertOk()
                ->assertViewHas('calendar',fn ($c)=>count($c['days'])>=29 && count($c['days'])<=31 && $c['mode']==='month');
            $this->get($url.'?calendar=week&date=2027-01-03&team='.$foreign->public_id,$headers)->assertNotFound();
        }
        foreach (['calendar[]=week','calendar=year','date[]=2027-01-03','date=2027-02-30'] as $query) {
            $this->get($url.'?'.$query)->assertNotFound();
        }
    }

    public function test_overview_counts_membership_independently_and_filters_without_changing_totals(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $owned = Team::factory()->for($owner,'owner')->create(['name'=>'Overview owned member']);
        $nonmember = Team::factory()->for($owner,'owner')->create(['name'=>'Overview owned nonmember']);
        $joined = Team::factory()->for($other,'owner')->create(['name'=>'Overview joined']);
        $foreign = Team::factory()->for($other,'owner')->create(['name'=>'Overview foreign']);
        foreach ([$owned,$joined] as $team) $team->members()->attach($owner->id,['game_id'=>$team->game_id]);
        $url = route('dashboard.teams.index');
        foreach ([[],['X-Team-Fragment'=>'1'],['X-Async-Fragment'=>'1']] as $headers) {
            $this->actingAs($owner)->get($url,$headers)->assertOk()
                ->assertViewHas('ownedTotal',2)
                ->assertViewHas('overview',fn ($o)=>$o['stats']['memberships']===2 && $o['stats']['owned_members']===1)
                ->assertSee('مالک و عضو')->assertSee('مالک (بدون عضویت)')->assertSee($joined->name)->assertDontSee($foreign->name);
            $this->get($url.'?q=nonmember&sort=name',$headers)->assertOk()->assertViewHas('ownedTotal',2)
                ->assertSee($nonmember->name)->assertDontSee($owned->name)->assertDontSee($joined->name);
        }
    }

    public function test_competition_dashboard_distinguishes_event_and_registration_without_mutation(): void
    {
        $owner = User::findOrFail(Seeded::MEMBER_ID);
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $game = \App\Models\Game::findOrFail(Seeded::GAME_ID);
        $team = Team::factory()->for($owner,'owner')->for($game)->create();
        $foreign = Team::factory()->for($other,'owner')->for($game)->create();
        $competition = \App\Models\Competition\Competition::findOrFail(Seeded::COMPETITION_OPEN);
        $competition->forceFill(['game_id'=>$game->id,'is_team'=>1,'is_fake'=>0,'publish'=>1,'approval_status'=>1,
            'status'=>3,'start_at'=>now()->subDay(),'end_at'=>null])->saveQuietly();
        $participant = $competition->participants()->create(['participant_type'=>$team->getMorphClass(),
            'participant_id'=>$team->id,'status'=>3,'placement'=>2,'quota'=>1]);
        $competition->participants()->create(['participant_type'=>$foreign->getMorphClass(),
            'participant_id'=>$foreign->id,'status'=>1,'quota'=>1]);
        $url = route('dashboard.teams.competitions.index',['team'=>$team->public_id,'theme'=>'dark']);
        foreach ([[],['X-Async-Fragment'=>'1']] as $headers) {
            $this->actingAs($owner)->get($url.'&status=running',$headers)->assertOk()
                ->assertSee('در حال برگزاری')->assertSee('پایان حضور')->assertSee('رتبه ثبت‌شده')
                ->assertDontSee($foreign->name)
                ->assertViewHas('counts',fn ($counts)=>$counts['running']===1 && $counts['registered']===1);
            $this->get($url.'&status=finished',$headers)->assertOk()
                ->assertViewHas('competitions',fn ($page)=>$page->total()===0);
        }
        $this->assertDatabaseHas('participants',['id'=>$participant->id,'status'=>3,'placement'=>2]);
        $this->get($url.'&status=invalid')->assertNotFound();
        $this->get(route('dashboard.teams.competitions.index',['team'=>$foreign->public_id]))->assertNotFound();
        $this->get(route('dashboard.teams.competitions.operations',['competitionId'=>$competition->id,'team'=>$team->public_id,'matches'=>'results']))
            ->assertOk()->assertSee('فیلتر برنامه و نتایج');
        $this->get(route('dashboard.teams.competitions.operations',['competitionId'=>$competition->id,'team'=>$foreign->public_id,'matches'=>'results']))
            ->assertNotFound();
    }

    public function test_overview_competition_totals_are_unique_and_exclude_unrelated_and_withdrawn_teams(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $game = \App\Models\Game::findOrFail(Seeded::GAME_ID);
        $first = Team::factory()->for($owner,'owner')->for($game)->create();
        $second = Team::factory()->for($owner,'owner')->for($game)->create();
        $foreign = Team::factory()->for($other,'owner')->for($game)->create();
        foreach ([Seeded::COMPETITION_OPEN=>3,Seeded::COMPETITION_PRIVATE=>1,Seeded::COMPETITION_DRAFT=>3] as $id=>$status) {
            $competition = \App\Models\Competition\Competition::findOrFail($id);
            $competition->forceFill(['game_id'=>$game->id,'is_team'=>1,'is_fake'=>0,'publish'=>1,'approval_status'=>1,
                'status'=>$status,'start_at'=>now()->addDay()])->saveQuietly();
            foreach (($id===Seeded::COMPETITION_DRAFT ? [$foreign,$first] : [$first,$second]) as $team) {
                $competition->participants()->create(['participant_type'=>$team->getMorphClass(),'participant_id'=>$team->id,
                    'status'=>$id===Seeded::COMPETITION_DRAFT && $team->id===$first->id ? 4 : 1,'quota'=>1]);
            }
        }
        $this->actingAs($owner)->get(route('dashboard.teams.index'),['X-Team-Fragment'=>'1'])->assertOk()
            ->assertViewHas('overview',fn ($o)=>$o['stats']['active']===1 && $o['stats']['upcoming']===1
                && $o['cards'][$first->id]['active']===1 && !isset($o['cards'][$foreign->id]));
    }

    public function test_refund_policy_is_global_admin_only_and_audited(): void
    {
        $settings = app(\App\Services\Team\TeamSettings::class);
        $admin = User::findOrFail(Seeded::GOD_ID);
        $game = \App\Models\Game::findOrFail(Seeded::GAME_ID);
        $url = route('admin.teams.settings.save');
        $this->assertSame(100, $settings->defaults()['competition_refund_percentage']);
        $this->actingAs($admin)->get(route('admin.teams.settings'))->assertOk()
            ->assertSee('settings[competition_refund_percentage]', false);
        foreach ([0, 37, 100] as $rate) {
            $this->post($url, ['revision'=>$settings->revision(), 'settings'=>['competition_refund_percentage'=>$rate]])
                ->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame($rate, $settings->forGame($game)['competition_refund_percentage']);
        }
        $this->assertDatabaseCount('team_setting_revisions', 3);
        $this->postJson($url, ['game_id'=>$game->id, 'revision'=>$settings->revision($game),
            'settings'=>['competition_refund_percentage'=>50]])->assertUnprocessable();
        // Exercise both the existing outer ACL and the independent domain policy.
        $staff = User::findOrFail(Seeded::STAFF_NONE_ID);
        $payload = ['revision'=>$settings->revision(), 'settings'=>['competition_refund_percentage'=>10]];
        $this->actingAs($staff)->post($url, $payload)->assertRedirect(route('admin.home'));
        $this->assertFalse(Gate::forUser($staff)->allows('manageSettings', Team::class));
        $this->withoutMiddleware(\App\Http\Middleware\Privileges::class);
        $this->postJson($url, $payload)->assertForbidden();
        $this->assertSame(100, $settings->defaults()['competition_refund_percentage']);
    }

    public function test_enrollment_guidance_distinguishes_no_team_from_missing_permission(): void
    {
        config(['teams.public_enabled' => true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $game = \App\Models\Game::findOrFail(Seeded::GAME_ID);
        $game->forceFill(['teams_enabled'=>true,'publish'=>1])->saveQuietly();
        $competition = \App\Models\Competition\Competition::findOrFail(Seeded::COMPETITION_OPEN);
        $competition->forceFill(['is_team'=>1,'is_public'=>1,'is_fake'=>0,'publish'=>1,'game_id'=>$game->id,
            'status'=>1,'start_at'=>now()->addDays(2),'registration_deadline'=>now()->addDay(),'end_at'=>null,
            'team_starter_count'=>2,'team_reserve_count'=>1,'team_refund_percentage'=>100,'entry_price'=>0])->saveQuietly();
        $url = route('dashboard.teams.competitions.registration',$competition->id);
        $this->actingAs($owner)->get($url)->assertOk()->assertSee('در این بازی هنوز تیمی ندارید.')
            ->assertSee(route('teams.public.index',['game'=>$game->id,'theme'=>'light']));
        $team = Team::factory()->for($owner,'owner')->for($game)->create(['name'=>'Guide team']);
        $team->members()->attach($member->id,['game_id'=>$game->id]);
        $this->actingAs($member)->get($url.'?theme=dark')->assertOk()
            ->assertSee('برای ثبت‌نام باید مالک یا کاپیتان دارای مجوز ثبت‌نام مسابقه باشید.')
            ->assertDontSee('در این بازی هنوز تیمی ندارید.');
        $this->postJson(route('dashboard.teams.competitions.registration.submit',$competition->id),[
            'team'=>$team->public_id,'operation'=>'register','consent'=>1,
        ])->assertNotFound();
        $this->actingAs($owner)->get($url.'?team='.$team->public_id)->assertOk()
            ->assertSee('Guide team');
        $this->assertDatabaseMissing('participants',['competition_id'=>$competition->id,'participant_id'=>$team->id,'participant_type'=>$team->getMorphClass()]);
    }

    public function test_team_competition_selection_is_read_only_and_permission_scoped(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $game = \App\Models\Game::findOrFail(Seeded::GAME_ID);
        $game->forceFill(['teams_enabled'=>true,'publish'=>1])->saveQuietly();
        $team = Team::factory()->for($owner,'owner')->for($game)->create(['name'=>'Enrollment Alpha']);
        $foreign = Team::factory()->for($other,'owner')->for($game)->create(['name'=>'Enrollment Foreign']);
        $competition = \App\Models\Competition\Competition::findOrFail(Seeded::COMPETITION_OPEN);
        $competition->forceFill(['is_team'=>1,'is_public'=>1,'is_fake'=>0,'publish'=>1,'game_id'=>$game->id,
            'status'=>1,'start_at'=>now()->addDays(2),'registration_deadline'=>now()->addDay(),'end_at'=>null,
            'team_starter_count'=>2,'team_reserve_count'=>1,'team_refund_percentage'=>100,'entry_price'=>0])->saveQuietly();
        $url = route('dashboard.teams.competitions.registration',$competition->id);
        $before = $competition->participants()->count();
        $this->get($url)->assertRedirect();
        $this->actingAs($owner)->get($url)->assertOk()->assertSee('Enrollment Alpha')->assertDontSee('Enrollment Foreign');
        $response = $this->get($url.'?team='.$team->public_id)->assertOk()->assertSee('data-selected-enrollment-team',false);
        $this->assertStringContainsString('no-store',(string) $response->headers->get('Cache-Control'));
        $this->get($url.'?team='.$foreign->public_id)->assertNotFound();
        $this->assertSame($before,$competition->participants()->count());
        $competition->forceFill(['is_public'=>0])->saveQuietly();
        $this->actingAs($other)->get($url)->assertNotFound();
        $competition->forceFill(['is_public'=>1,'is_team'=>0])->saveQuietly();
        $this->actingAs($owner)->get($url)->assertNotFound();
    }


    public function test_owner_dissolution_rejects_stale_ownership_even_for_superadmin(): void
    {
        $former = User::findOrFail(Seeded::GOD_ID);
        $current = User::findOrFail(Seeded::ORGANIZER_ID);
        $team = Team::factory()->for($former,'owner')->create();
        $stale = clone $team;
        $team->forceFill(['owner_id'=>$current->id])->saveQuietly();
        try {
            app(\App\Services\Team\TeamLifecycle::class)->dissolveAsOwner($former,$stale,'Stale owner request');
            $this->fail('A former owner must not inherit administrator privileges in the owner action.');
        } catch (\Illuminate\Auth\Access\AuthorizationException) {
            $this->assertDatabaseHas('teams',['id'=>$team->id,'owner_id'=>$current->id,'lifecycle_status'=>'active']);
            $this->assertDatabaseMissing('team_lifecycle_revisions',['team_id'=>$team->id,'new_status'=>'dissolved']);
        }
    }

    public function test_owner_dissolution_is_confirmed_scoped_and_preserves_history(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($owner,'owner')->create();
        $team->members()->attach($member->id,['game_id'=>$team->game_id]);
        $page = route('dashboard.teams.index',['team'=>$team->public_id]);
        $action = route('dashboard.teams.dissolve',$team->public_id);
        $input = ['reason'=>'Owner decision','confirm_team'=>$team->public_id,'consent'=>1,'theme'=>'dark'];
        $this->actingAs($member)->get($page)->assertOk()->assertDontSee('data-team-dissolution',false);
        $this->postJson($action,$input)->assertNotFound();
        $this->actingAs($owner)->get($page)->assertOk()->assertDontSee('data-team-dissolution',false);
        $this->get($page.'&section=settings')->assertOk()->assertSee('data-team-dissolution',false);
        $this->postJson($action,array_merge($input,['consent'=>0]))->assertUnprocessable();
        $this->assertDatabaseHas('teams',['id'=>$team->id,'lifecycle_status'=>'active']);
        $this->post($action,$input)->assertRedirect(route('dashboard.teams.index',['team'=>$team->public_id,'theme'=>'dark']));
        $this->assertDatabaseHas('teams',['id'=>$team->id,'lifecycle_status'=>'dissolved']);
        $this->assertDatabaseHas('team_lifecycle_revisions',['team_id'=>$team->id,'actor_id'=>$owner->id,'new_status'=>'dissolved','reason'=>'Owner decision']);
        $this->assertDatabaseHas('team_membership_events',['team_id'=>$team->id,'user_id'=>$member->id,'event'=>'team_dissolved']);
        $this->assertDatabaseMissing('team_memberships',['team_id'=>$team->id,'user_id'=>$member->id]);
        $this->get($page)->assertOk()->assertDontSee('data-team-dissolution',false);
    }

    public function test_followed_teams_are_private_filtered_and_reconciled_after_unfollow(): void
    {
        config(['teams.public_enabled'=>true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $viewer = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner,'owner')->create(['name'=>'Followed Contract Alpha']);
        $hidden = Team::factory()->for($owner,'owner')->create(['name'=>'Followed Hidden Beta']);
        $other = Team::factory()->for($owner,'owner')->create(['name'=>'Other Followed Gamma']);
        foreach ([$team,$hidden] as $item) {
            $item->likes()->create(['action'=>'follow','user_id'=>$viewer->id]);
        }
        $other->likes()->create(['action'=>'follow','user_id'=>$owner->id]);
        $hidden->forceFill(['lifecycle_status'=>'suspended'])->save();
        $url = route('dashboard.teams.followed');
        $this->get($url)->assertRedirect();
        $this->actingAs($viewer);
        foreach ([[],['X-Async-Fragment'=>'1']] as $headers) {
            $response = $this->get($url,$headers)->assertOk()
                ->assertSee($team->name)->assertDontSee($hidden->name)->assertDontSee($other->name)
                ->assertSee('data-follow-initial="1"',false)->assertSee('data-followed-teams',false)
                ->assertSee('ui-discovery-card--arena', false)
                ->assertSee('ui-discovery-card-footer', false)
                ->assertSee('data-follow-presentation="heart"', false);
            $this->assertStringContainsString('no-store',(string) $response->headers->get('Cache-Control'));
        }
        $this->get($url.'?q=not-found')->assertOk()->assertDontSee($team->name)->assertSee('تیمی مطابق فیلترها یافت نشد.');
        $this->get($url.'?game='.$team->game_id)->assertOk()->assertSee($team->name);
        app(\App\Services\Team\TeamFollowService::class)->set($viewer,$team->public_id,false);
        $this->get($url,['X-Async-Fragment'=>'1'])->assertOk()->assertDontSee($team->name)->assertSee('هنوز تیمی را دنبال نکرده‌اید.');
        $this->actingAs($owner)->get($url)->assertOk()->assertSee($other->name)->assertDontSee($team->name);
        config(['teams.public_enabled'=>false]);
        $this->get($url)->assertNotFound();
    }

    public function test_owner_tariff_editor_preserves_native_async_and_json_contracts(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $team->members()->attach($member->id, ['game_id'=>$team->game_id]);
        $page = route('dashboard.teams.membership.index', ['team'=>$team->public_id]);
        $url = route('dashboard.teams.finance.membership', ['publicId'=>$team->public_id,'operation'=>'tariff']);
        $service = app(\App\Services\Team\Finance\TeamMembershipTariff::class);
        $this->actingAs($member)->get($page)->assertOk()->assertDontSee('id="membership-tariff"', false);
        $this->postJson($url, ['amount'=>100000,'revision'=>0])->assertForbidden();
        $this->actingAs($owner)->get($page)->assertOk()
            ->assertSee('id="membership-tariff"', false)->assertSee('name="revision" value="0"', false)
            ->assertSee('رایگان')->assertSee($url, false);
        $this->postJson($url, ['amount'=>99999,'revision'=>0], ['X-Async-Form'=>'1'])
            ->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->post($url, ['amount'=>100000,'revision'=>0])->assertRedirect($page);
        $first = $service->quote($team);
        $this->assertSame(100000, $first['amount']);
        $this->postJson($url, ['amount'=>200000,'revision'=>0], ['X-Async-Form'=>'1'])
            ->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->assertSame($first, $service->quote($team));
        $this->postJson($url, ['amount'=>200000,'revision'=>$first['revision_id']], ['X-Async-Form'=>'1'])
            ->assertOk()->assertHeader('X-Async-Form','1')->assertJsonPath('url',$page);
        $second = $service->quote($team);
        $this->assertSame(200000, $second['amount']);
        $this->postJson($url, ['amount'=>0,'revision'=>$second['revision_id']])
            ->assertOk()->assertJsonPath('amount',0);
        $this->assertSame(0, $service->quote($team)['amount']);
        $this->assertDatabaseMissing('team_wallets', ['team_id'=>$team->id]);
        config(['teams.dashboard_enabled'=>false]);
        $this->postJson($url, ['amount'=>100000,'revision'=>0])->assertNotFound();
    }

    public function test_paid_membership_http_consent_and_replay_are_safe(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $member->wallet = 500000;
        $member->saveQuietly();
        $team = Team::factory()->for($owner,'owner')->create(['membership_mode'=>'approval']);
        $service = app(\App\Services\Team\TeamMembershipService::class);
        $quote = app(\App\Services\Team\Finance\TeamMembershipTariff::class)->configure($owner,$team,100000,0);
        $id = $service->request($member,$team);
        $url = fn ($op) => route('dashboard.teams.finance.membership',['publicId'=>$team->public_id,'operation'=>$op]);
        $this->actingAs($owner)->postJson($url('approve'),['request_id'=>$id],['X-Async-Form'=>'1'])
            ->assertOk()->assertHeader('X-Async-Form','1');
        $this->assertSame(500000,(int) $member->fresh()->wallet);
        $payload = ['request_id'=>$id,'amount'=>100000,'revision'=>$quote['revision_id'],'key'=>'ui-paid-test'];
        $this->actingAs($member)->postJson($url('accept'),$payload,['X-Async-Form'=>'1'])
            ->assertUnprocessable()->assertJsonValidationErrors('confirm_payment');
        $payload['confirm_payment'] = '1';
        $this->postJson($url('accept'),$payload,['X-Async-Form'=>'1'])->assertOk()->assertHeader('X-Async-Form','1');
        $this->postJson($url('accept'),$payload)->assertOk()->assertJsonPath('ok',true);
        $this->assertSame(400000,(int) $member->fresh()->wallet);
        $this->assertDatabaseHas('team_memberships',['team_id'=>$team->id,'user_id'=>$member->id]);
        $this->assertDatabaseCount('team_membership_periods',1);
    }

    public function test_membership_renewal_view_and_payment_follow_current_period(): void
    {
        $this->travelTo(now()->setDate(2028, 1, 1)->setTime(12, 0));
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $member->wallet = 500000;
        $member->saveQuietly();
        $team = Team::factory()->for($owner,'owner')->create(['membership_mode'=>'open']);
        $quote = app(\App\Services\Team\Finance\TeamMembershipTariff::class)->configure($owner,$team,100000,0);
        $first = app(\App\Services\Team\TeamMembershipService::class)->joinPaid($member,$team,$quote['revision_id'],100000,'renew-ui-first');
        $page = route('dashboard.teams.membership.index',['team'=>$team->public_id]);
        $dialog = 'id="renew-membership-'.$team->public_id.'"';
        $this->actingAs($member)->get($page)->assertOk()->assertSee($dialog,false)->assertSee('دارای اعتبار')
            ->assertSee('name="previous" value="'.$first->id.'"',false);
        $url = route('dashboard.teams.finance.membership',['publicId'=>$team->public_id,'operation'=>'renew']);
        $payload = ['amount'=>100000,'revision'=>$quote['revision_id'],'previous'=>$first->id,'key'=>'renew-ui-second','confirm_payment'=>1];
        $this->postJson($url,$payload,['X-Async-Form'=>'1'])->assertOk()->assertHeader('X-Async-Form','1');
        $this->postJson($url,$payload)->assertOk();
        $this->assertSame(300000,(int) $member->fresh()->wallet);
        $this->get($page)->assertOk()->assertSee('دوره بعدی رزرو شده')->assertDontSee($dialog,false);
        $this->travelTo(now()->addYears(2)->addDay());
        $this->get($page)->assertOk()->assertSee('مهلت تمدید')->assertSee($dialog,false);
        $this->travelTo(now()->addDays(8));
        $this->get($page)->assertOk()->assertSee('مهلت تمدید پایان یافته')->assertDontSee($dialog,false);
        $this->assertDatabaseCount('team_membership_periods',2);
        $this->travelBack();
    }

    public function test_membership_history_is_private_and_revenue_excludes_other_wallet_activity(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $member->wallet = 500000;
        $member->saveQuietly();
        $team = Team::factory()->for($owner,'owner')->create(['membership_mode'=>'open','name'=>'Private history team']);
        $team->members()->attach($owner->id,['game_id'=>$team->game_id]);
        $quote = app(\App\Services\Team\Finance\TeamMembershipTariff::class)->configure($owner,$team,100000,0);
        $period = app(\App\Services\Team\TeamMembershipService::class)->joinPaid($member,$team,$quote['revision_id'],100000,'history-ui');
        app(\App\Services\Team\TeamMembershipDeparture::class)->leave($member,$team);
        app(\App\Services\Team\Finance\TeamMembershipPeriod::class)->refund($owner,$team,(int) $period->id,40000,'history test');
        $history = app(\App\Services\Team\Finance\MembershipHistoryView::class);
        $this->assertSame(1,$history->personal($member)['periods']->total());
        $this->assertSame(0,$history->personal($owner)['periods']->total());
        $summary = $history->revenue($owner,$team);
        $this->assertSame(100000,$summary['gross']);
        $this->assertSame(40000,$summary['refunded']);
        $this->assertSame(60000,$summary['net']);
        $this->actingAs($member)->get(route('dashboard.teams.membership.index'))->assertOk()
            ->assertSee('سوابق عضویت و پرداخت‌های من')->assertSee('Private history team')->assertSee('40,000')
            ->assertDontSee('history test')->assertDontSee('history-ui');
        $this->get(route('dashboard.teams.finance.wallet.dashboard',$team->public_id))->assertForbidden();
        $this->actingAs($owner)->get(route('dashboard.teams.finance.wallet.dashboard',$team->public_id))->assertOk()
            ->assertSee('درآمد حق عضویت')->assertSee('60,000');
    }

    public function test_async_membership_form_preserves_validation_and_native_redirect_contract(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $url = route('dashboard.teams.membership.invite');
        $payload = ['team'=>$team->public_id,'username'=>$member->username];
        $this->actingAs($owner)->postJson($url,['team'=>$team->public_id],['X-Async-Form'=>'1'])
            ->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->actingAs($member)->postJson($url,$payload,['X-Async-Form'=>'1'])->assertForbidden();
        $this->actingAs($owner)->postJson($url,$payload,['X-Async-Form'=>'1'])
            ->assertOk()->assertHeader('X-Async-Form','1')
            ->assertJsonPath('url',route('dashboard.teams.membership.index',['team'=>$team->public_id]));
        $this->get(route('dashboard.teams.membership.index',['team'=>$team->public_id]))
            ->assertOk()->assertSee('data-async-form',false);
    }

    public function test_last_member_departure_guidance_and_server_guard_are_role_scoped(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner,'owner')->create();
        $team->members()->attach($owner->id,['game_id'=>$team->game_id]);
        $page = route('dashboard.teams.membership.index',['team'=>$team->public_id,'theme'=>'dark']);
        $action = route('dashboard.teams.membership.leave');
        $message = \App\Services\Team\TeamMembershipDeparture::LAST_MEMBER_MESSAGE;
        $this->actingAs($owner)->get($page)->assertOk()->assertSee('data-team-last-member',false)
            ->assertSee('بررسی شرایط انحلال تیم')->assertSee('#team-dissolution')->assertDontSee('id="leave-team"',false);
        $this->postJson($action,['team'=>$team->public_id],['X-Async-Form'=>'1'])
            ->assertUnprocessable()->assertJsonPath('errors.membership.0',$message);
        $this->from($page)->post($action,['team'=>$team->public_id])->assertRedirect($page)
            ->assertSessionHasErrors(['membership'=>$message]);
        $this->assertDatabaseHas('team_memberships',['team_id'=>$team->id,'user_id'=>$owner->id]);
        $this->assertDatabaseHas('teams',['id'=>$team->id,'lifecycle_status'=>'active']);
        $team->members()->attach($member->id,['game_id'=>$team->game_id]);
        $this->get($page)->assertOk()->assertSee('id="leave-team"',false)->assertDontSee('data-team-last-member',false);
        $this->post($action,['team'=>$team->public_id])->assertRedirect(route('dashboard.teams.index'));
        $this->assertDatabaseMissing('team_memberships',['team_id'=>$team->id,'user_id'=>$owner->id]);
        $this->assertDatabaseHas('teams',['id'=>$team->id,'owner_id'=>$owner->id,'lifecycle_status'=>'active']);
        $this->actingAs($member)->get($page)->assertOk()->assertSee('data-team-last-member',false)
            ->assertSee('از مالک تیم بخواهید')->assertDontSee('بررسی شرایط انحلال تیم')->assertDontSee('id="leave-team"',false);
        $this->postJson($action,['team'=>$team->public_id])->assertUnprocessable()->assertJsonPath('errors.membership.0',$message);
        $this->actingAs($owner)->get($page)->assertOk()->assertDontSee('حذف عضو');
        $this->postJson(route('dashboard.teams.membership.kick'),['team'=>$team->public_id,'member_id'=>$member->id])
            ->assertUnprocessable()->assertJsonPath('errors.membership.0',$message);
        $this->assertDatabaseHas('team_memberships',['team_id'=>$team->id,'user_id'=>$member->id]);
        $this->assertDatabaseMissing('team_membership_events',['team_id'=>$team->id,'user_id'=>$member->id,'event'=>'kicked']);
    }

    public function test_guest_and_disabled_feature_cannot_open_dashboard(): void
    {
        $this->get(route('dashboard.teams.index'))->assertRedirect();
        config(['teams.dashboard_enabled' => false]);
        $this->actingAs(User::findOrFail(Seeded::MEMBER_ID))->get(route('dashboard.teams.index'))->assertNotFound();
    }

    public function test_owner_and_member_lists_and_detail_are_scoped(): void
    {
        $user = User::findOrFail(Seeded::MEMBER_ID);
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $owned = Team::factory()->for($user, 'owner')->create(['name' => 'Owned unique']);
        $joined = Team::factory()->for($other, 'owner')->create(['name' => 'Joined unique']);
        $foreign = Team::factory()->for($other, 'owner')->create(['name' => 'Foreign unique']);
        $joined->members()->attach($user->id, ['game_id' => $joined->game_id]);
        $this->actingAs($user)->get(route('dashboard.teams.index'))
            ->assertOk()->assertSee('Owned unique')->assertSee('Joined unique')->assertDontSee('Foreign unique')
            ->assertSee('modern-glass')->assertSee('ui-team-panel-tabs')->assertSee('team-panel-guide');
        $this->get(route('dashboard.teams.index', ['team' => $joined->public_id,'section'=>'members']))
            ->assertOk()->assertSee('نقش شما: عضو')->assertSee($user->username);
        $this->get(route('dashboard.teams.index', ['team' => $owned->public_id]))
            ->assertOk()->assertSee('نقش شما: مالک')->assertSee('data-hero-variant="compact"', false)
            ->assertDontSee('data-hero-variant="cover"', false);
        $owned->forceFill(['cover_path' => 'teams/covers/test.jpg'])->saveQuietly();
        $this->get(route('dashboard.teams.index', ['team' => $owned->public_id]))
            ->assertOk()->assertSee('نقش شما: مالک')->assertSee('data-hero-variant="cover"', false);
        $this->get(route('dashboard.teams.index', ['team' => $foreign->public_id]))->assertNotFound();
        $this->assertFalse(Gate::forUser($user)->allows('update', $joined));
        $joined->members()->detach($user->id);
        $this->get(route('dashboard.teams.index', ['team' => $joined->public_id]))->assertNotFound();
    }

    public function test_workspace_sections_preserve_scope_and_sensitive_actions(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner,'owner')->create();
        $team->members()->attach($member->id,['game_id'=>$team->game_id]);
        $url = route('dashboard.teams.index',['team'=>$team->public_id,'theme'=>'dark']);
        foreach ([[],['X-Team-Fragment'=>'1'],['X-Async-Fragment'=>'1']] as $headers) {
            $this->actingAs($owner)->get($url,$headers)->assertOk()
                ->assertSee('data-team-management-actions',false)->assertSee('ui-team-selected-workspace',false)
                ->assertSee('data-ui-action-menu',false)->assertDontSee('id="team-roster"',false);
            $this->get($url.'&section=members',$headers)->assertOk()->assertSee('id="team-roster"',false)
                ->assertSee($member->username)->assertDontSee('data-team-management-actions',false);
            $this->get($url.'&section=performance',$headers)->assertOk()->assertSee('آمار رسمی تیم');
            $this->get($url.'&section=honors',$headers)->assertOk()->assertSee('افتخارات رسمی تیم');
            $this->get($url.'&section=settings',$headers)->assertOk()->assertSee('data-team-dissolution',false);
            $this->actingAs($member)->get($url.'&section=settings',$headers)->assertOk()
                ->assertDontSee('data-team-dissolution',false);
        }
        $this->actingAs($owner)->get(route('dashboard.teams.captains.index',['team'=>$team->public_id]))
            ->assertOk()->assertSee('data-captain-permissions',false)->assertSee('id="captains-form"',false)
            ->assertSee('name="revision"',false)->assertSee('form="captains-form"',false);
    }

    public function test_selected_team_workspace_scopes_actions_and_switcher_to_current_roles(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $captain = User::findOrFail(Seeded::MEMBER_ID);
        $member = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($owner,'owner')->create(['name'=>'Workspace team']);
        $foreign = Team::factory()->for($member,'owner')->create(['name'=>'Unrelated workspace']);
        $team->members()->attach($captain->id, ['game_id'=>$team->game_id,'captain_priority'=>1,
            'captain_permissions'=>json_encode(['publish_content'], JSON_THROW_ON_ERROR)]);
        $team->members()->attach($member->id, ['game_id'=>$team->game_id]);
        $context = ['team'=>$team->public_id,'theme'=>'dark'];
        $url = route('dashboard.teams.index',$context);
        foreach ([[],['X-Async-Fragment'=>'1'],['X-Team-Fragment'=>'1']] as $headers) {
            $this->actingAs($owner)->get($url,$headers)->assertOk()
                ->assertSee('data-selected-team="'.$team->public_id.'"',false)
                ->assertSee('مالک (بدون عضویت)')->assertSee('مدیریت کاپیتان‌ها')
                ->assertSee('data-team-finance-actions',false)->assertSee('درخواست برداشت وجه')
                ->assertSee('دعوت و بررسی درخواست‌ها')->assertSee('بررسی شرایط انحلال تیم')
                ->assertDontSee('خلاصه تیم‌های من')->assertDontSee($foreign->name);
            $this->actingAs($captain)->get($url,$headers)->assertOk()
                ->assertSee('نقش شما: کاپیتان 1')->assertSee('data-team-finance-actions',false)
                ->assertDontSee('درخواست برداشت وجه')->assertDontSee('دعوت و بررسی درخواست‌ها')
                ->assertDontSee('انتقال مالکیت این تیم')->assertDontSee($foreign->name);
            $this->actingAs($member)->get($url,$headers)->assertOk()
                ->assertSee('نقش شما: عضو')->assertDontSee('data-team-finance-actions',false)
                ->assertDontSee('درخواست برداشت وجه')->assertDontSee('انتقال مالکیت این تیم');
        }
        $this->actingAs($owner)->get(route('dashboard.teams.membership.index',$context))->assertOk()
            ->assertSee(e($url),false);
        $this->get(route('dashboard.teams.competitions.index',$context))->assertOk()->assertSee(e($url),false);
        $this->get(route('dashboard.teams.competitions.index',['team'=>$foreign->public_id]))->assertNotFound();
        $team->members()->attach($owner->id,['game_id'=>$team->game_id]);
        $this->get($url)->assertOk()->assertSee('مالک و عضو');
        $team->members()->detach($captain->id);
        $this->actingAs($captain)->get($url,['X-Team-Fragment'=>'1'])->assertNotFound();
    }

    public function test_owned_membership_is_not_duplicated_in_dashboard_lists(): void
    {
        $owner = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Unique owner roster']);
        $team->members()->attach($owner->id, ['game_id' => $team->game_id]);
        $response = $this->actingAs($owner)->get(route('dashboard.teams.index'))->assertOk();
        $this->assertSame(1, substr_count($response->getContent(), '<h3><bdi>Unique owner roster</bdi></h3>'));
        $response->assertSee('عضویت در سایر تیم‌ها');
    }

    public function test_personal_dashboard_does_not_inherit_admin_access(): void
    {
        $team = Team::factory()->for(User::findOrFail(Seeded::MEMBER_ID), 'owner')->create();
        $admin = User::findOrFail(Seeded::GOD_ID);
        $this->assertTrue(Gate::forUser($admin)->allows('view', $team));
        $this->assertFalse(Gate::forUser($admin)->allows('viewDashboard', $team));
        $this->actingAs($admin)->get(route('dashboard.teams.index', ['team' => $team->public_id]))->assertNotFound();
    }

    public function test_inactive_account_denied_and_invalid_selection_rejected(): void
    {
        $user = User::findOrFail(Seeded::MEMBER_ID);
        $this->actingAs($user)->get(route('dashboard.teams.index', ['team' => ['invalid']]))->assertNotFound();
        $user->forceFill(['inactive' => 1])->saveQuietly();
        $this->assertFalse(Gate::forUser($user)->allows('accessDashboard', Team::class));
    }

    public function test_fragment_is_private_and_revocation_removes_access(): void
    {
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $owner = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Private fragment team']);
        $team->members()->attach($member->id, ['game_id' => $team->game_id]);
        $this->actingAs($member)->get(route('dashboard.teams.index', ['team' => $team->public_id]), ['X-Team-Fragment' => '1'])
            ->assertOk()->assertHeader('X-Team-Fragment', '1')->assertSee('Private fragment team')
            ->assertDontSee('<html', false)->assertDontSee('pusher.min.js');
        $team->members()->detach($member->id);
        $this->get(route('dashboard.teams.index', ['team' => $team->public_id]), ['X-Team-Fragment' => '1'])->assertNotFound();
        $this->get(route('dashboard.teams.index'), ['X-Team-Fragment' => '1'])
            ->assertOk()->assertDontSee('Private fragment team');
    }

    public function test_shared_polish_gallery_previews_are_available_only_to_super_admin(): void
    {
        $this->actingAs(User::findOrFail(Seeded::GOD_ID))
            ->get(route('admin.ui-kit'))->assertOk()
            ->assertSee('data-ui-action-menu', false)
            ->assertSee('id="gallery-responsive-dialog"', false)
            ->assertSee('data-presentation="responsive"', false)
            ->assertSee('feedback.action-menu');
        $this->actingAs(User::findOrFail(Seeded::MEMBER_ID))
            ->get(route('admin.ui-kit'))->assertRedirect(route('home'))
            ->assertDontSee('gallery-responsive-dialog', false);
    }

    public function test_team_live_connection_icon_retains_accessible_status_and_manual_refresh(): void
    {
        $this->actingAs(User::findOrFail(Seeded::MEMBER_ID))
            ->get(route('dashboard.teams.index'))->assertOk()
            ->assertSee('data-team-connection="checking"', false)
            ->assertSee('data-atorit-icon="cloud"', false)
            ->assertSee('data-atorit-icon="cloud-off"', false)
            ->assertSee('data-atorit-icon="refresh-cw"', false)
            ->assertSee('data-team-status role="status" class="ui-sr-only"', false)
            ->assertSee('data-team-refresh', false)
            ->assertSee('aria-label="به‌روزرسانی"', false)
            ->assertSee('data-button-size="icon"', false)
            ->assertDontSee('>به‌روزرسانی</a>', false);
    }

    public function test_realtime_settings_do_not_expose_server_secret(): void
    {
        config(['broadcasting.default' => 'pusher', 'broadcasting.connections.pusher.key' => 'public-test-key',
            'broadcasting.connections.pusher.secret' => 'private-secret-not-for-browser']);
        $this->actingAs(User::findOrFail(Seeded::MEMBER_ID))->get(route('dashboard.teams.index'))
            ->assertOk()->assertSee('data-team-live', false)->assertSee('public-test-key')
            ->assertDontSee('private-secret-not-for-browser');
    }

    public function test_shared_form_components_render_accessible_errors_and_reject_array_old_input(): void
    {
        $owner = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $url = route('dashboard.teams.edit', $team->public_id);
        $this->actingAs($owner)->from($url)->patch(route('dashboard.teams.update', $team->public_id), [
            'name' => ['invalid'], 'description' => ['invalid'],
        ])->assertRedirect($url)->assertSessionHasErrors(['name', 'description']);
        $this->get($url)->assertOk()
            ->assertSee('for="field-name"', false)
            ->assertSee('id="field-name"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="field-name-error"', false)
            ->assertSee('id="field-name-error"', false);
    }

    public function test_owner_can_edit_without_pro_and_cannot_change_identity(): void
    {
        $owner = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $this->actingAs($owner)->get(route('dashboard.teams.edit', $team->public_id))->assertOk();
        $this->patch(route('dashboard.teams.update', $team->public_id), [
            'name' => 'Updated team', 'description' => 'Updated description',
            'owner_id' => Seeded::VERIFIED_ID, 'game_id' => 999999,
        ])->assertRedirect(route('dashboard.teams.index', ['team' => $team->public_id]));
        $this->assertDatabaseHas('teams', ['id' => $team->id, 'name' => 'Updated team',
            'owner_id' => $owner->id, 'game_id' => $team->game_id]);
    }

    public function test_team_profile_fields_and_avatar_are_editable_and_public(): void
    {
        Storage::fake('public');
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Team original']);

        $this->actingAs($owner)->patch(route('dashboard.teams.update', $team->public_id), [
            'name' => 'Team updated',
            'description' => 'Team introduction',
            'tagline' => 'Team spirit',
            'region' => 'Tehran, Iran',
            'avatar' => UploadedFile::fake()->image('logo.png', 100, 100),
            'public_id' => 'malicious-override',
            'game_id' => 99999,
        ])->assertRedirect();

        $team->refresh();
        $this->assertSame('Team updated', $team->name);
        $this->assertSame('Team spirit', $team->tagline);
        $this->assertSame('Tehran, Iran', $team->region);
        $this->assertSame(26, strlen($team->public_id));
        $this->assertNotNull($team->avatar_path);
        Storage::disk('public')->assertExists($team->avatar_path);

        config(['teams.public_enabled' => true]);
        $this->get(route('teams.public.show', $team->username))->assertOk()
            ->assertSee('Team spirit')->assertSee('Tehran, Iran')
            ->assertSee('teams/avatars/', false);
        $this->get(route('dashboard.teams.edit', $team->public_id))->assertOk()
            ->assertSee('شعار تیم')->assertSee('منطقه جغرافیایی تیم')->assertSee('تصویر تیم')->assertSee('ui-kit-upload')->assertSee('ui-team-editor-current', false)
            ->assertSee('data-image-editor', false)->assertSee('teams/avatars/', false)
            ->assertDontSee('data-hero-variant=', false);

        $oldPath = $team->avatar_path;
        $this->patch(route('dashboard.teams.update', $team->public_id), [
            'name' => $team->name,
            'tagline' => '',
            'region' => '',
            'remove_avatar' => 1,
        ])->assertRedirect();
        $team->refresh();
        $this->assertNull($team->tagline);
        $this->assertNull($team->region);
        $this->assertNull($team->avatar_path);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_shared_dashboard_navigation_is_feature_gated_and_shell_only(): void
    {
        $viewer = User::findOrFail(Seeded::ORGANIZER_ID);
        $this->actingAs($viewer);
        config(['teams.dashboard_enabled'=>true, 'teams.public_enabled'=>true]);
        $this->get(route('dashboard.teams.index'))->assertOk()
            ->assertSee('data-async-dashboard-nav', false)
            ->assertSee('data-async-compact-loading', false)
            ->assertSee('data-loading-mode="inline"', false)
            ->assertSee('data-dashboard-route="dashboard.teams.index"', false)
            ->assertSee('data-dashboard-route="dashboard.teams.membership.index"', false)
            ->assertSee('data-dashboard-route="teams.public.index"', false);
        $this->get(route('dashboard.teams.index'), ['X-Async-Fragment'=>'1'])->assertOk()
            ->assertDontSee('data-async-dashboard-nav', false)
            ->assertDontSee('data-async-compact-loading', false);
        config(['teams.dashboard_enabled'=>false, 'teams.public_enabled'=>false]);
        $groups = app(\App\Services\Navigation\DashboardNavigation::class)->groups($viewer);
        $routes = collect($groups)->pluck('items')->flatten(1)->pluck('route')->all();
        $this->assertContains('dashboard.wallet', $routes);
        $this->assertContains('dashboard.logout', $routes);
        $this->assertNotContains('dashboard.teams.index', $routes);
        $this->assertNotContains('teams.public.index', $routes);
    }

    public function test_selected_workspace_has_contextual_overview_without_changing_sections(): void
    {
        $actor = User::findOrFail(Seeded::ORGANIZER_ID);
        $team = Team::factory()->for($actor,'owner')->create(['name'=>'Workspace fixture']);
        $context = ['team'=>$team->public_id,'theme'=>'dark'];
        $this->actingAs($actor)->get(route('dashboard.teams.index',$context))->assertOk()
            ->assertSee('data-team-workspace-overview',false)
            ->assertSee('فعالیت‌های تیم')->assertSee('مشاهده همه اعضا')
            ->assertSee('data-team-management-actions',false);
        $this->get(route('dashboard.teams.index',$context+['section'=>'members']))->assertOk()
            ->assertDontSee('data-team-workspace-overview',false)->assertSee('اعضای فعلی');
    }

    public function test_my_teams_home_uses_shared_cards_and_preserves_create_permission(): void
    {
        config(['teams.public_enabled'=>true]);
        $actor = User::findOrFail(Seeded::ORGANIZER_ID);
        $team = Team::factory()->for($actor,'owner')->create(['name'=>'Home card fixture']);
        $this->actingAs($actor)->get(route('dashboard.teams.index'))->assertOk()
            ->assertSee('ui-team-home-hero',false)->assertSee('ui-team-home-layout',false)
            ->assertSee('data-team-context-card',false)->assertSee($team->name)
            ->assertSee('خلاصه تیم‌های من')->assertSee('دسترسی سریع');
        $this->get(route('dashboard.teams.index',['team'=>$team->public_id]))->assertOk()
            ->assertDontSee('ui-team-home-hero',false);
    }

    public function test_team_module_primary_navigation_and_context_links_are_scoped(): void
    {
        config(['teams.public_enabled'=>true]);
        $actor = User::findOrFail(Seeded::ORGANIZER_ID);
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $first = Team::factory()->for($actor,'owner')->create(['name'=>'Navigation first']);
        $second = Team::factory()->for($actor,'owner')->create(['name'=>'Navigation second']);
        $foreign = Team::factory()->for($other,'owner')->create(['name'=>'Navigation foreign']);
        $url = route('dashboard.teams.index',['team'=>$first->public_id,'theme'=>'dark']);
        $response = $this->actingAs($actor)->get($url)->assertOk()
            ->assertSee('data-team-primary-nav',false)->assertSee('کشف تیم‌ها')
            ->assertSee('دعوت‌ها و درخواست‌ها')->assertSee('data-async-secondary-nav',false)
            ->assertSee('id="dashboard-team-context-options"',false)
            ->assertSee(e(route('dashboard.teams.index',['team'=>$second->public_id,'theme'=>'dark'])),false)
            ->assertDontSee($foreign->name);
        $this->assertMatchesRegularExpression('/<a href="[^"]*dashboard\/teams\?theme=dark"\s+aria-current="page"/', $response->getContent());
        $this->get($url,['X-Async-Fragment'=>'1'])->assertOk()
            ->assertSee('id="dashboard-team-context-options"',false)->assertDontSee('data-team-primary-nav',false);
        $this->get(route('dashboard.teams.followed',['theme'=>'dark']))->assertOk()
            ->assertSee('data-team-cross-shell',false);
        $this->get(route('teams.public.index'))->assertOk()->assertSee('ui-team-public-nav',false);
        config(['teams.public_enabled'=>false]);
        $this->get($url)->assertOk()->assertDontSee('data-team-cross-shell',false);
        $this->get(route('dashboard.teams.index',['team'=>$foreign->public_id]))->assertNotFound();
    }

    public function test_team_panel_shared_topbar_is_unique_and_not_in_fragments(): void
    {
        $viewer = User::findOrFail(Seeded::ORGANIZER_ID);
        $this->actingAs($viewer);
        $url = route('dashboard.teams.index', ['theme'=>'dark']);
        $response = $this->get($url)->assertOk()
            ->assertSee('ui-public-header ui-public-topbar', false)
            ->assertSee('ui-team-site-header', false)
            ->assertSee('data-async-primary-nav', false)
            ->assertSee('data-async-dashboard-nav', false)
            ->assertDontSee('ui-team-panel-brand', false);
        $this->assertSame(1, substr_count($response->getContent(), 'class="ui-public-header ui-public-topbar"'));
        $this->assertSame(1, substr_count($response->getContent(), 'class="ui-theme-switch"'));
        $this->get($url, ['X-Async-Fragment'=>'1'])->assertOk()
            ->assertDontSee('ui-public-topbar', false)
            ->assertDontSee('ui-team-site-header', false)
            ->assertDontSee('data-async-dashboard-nav', false);
    }

    public function test_team_panel_reuses_shared_footer_once_outside_async_fragments(): void
    {
        $viewer = User::findOrFail(Seeded::ORGANIZER_ID);
        $this->actingAs($viewer);
        foreach (['dashboard.teams.index', 'dashboard.teams.content.index', 'dashboard.teams.membership.index'] as $name) {
            $url = route($name, ['theme'=>'dark']);
            $response = $this->get($url)->assertOk()
                ->assertSee('class="ui-public-footer"', false)
                ->assertSee('ui-public-footer-contact', false)
                ->assertSee('ui-public-trust', false);
            $this->assertSame(1, substr_count($response->getContent(), 'class="ui-public-footer"'));
            $this->get($url, ['X-Async-Fragment'=>'1'])->assertOk()
                ->assertDontSee('ui-public-footer', false);
        }
    }

    public function test_team_panel_reuses_accessible_theme_switch_with_native_fallback(): void
    {
        $viewer = User::findOrFail(Seeded::ORGANIZER_ID);
        $this->actingAs($viewer);
        foreach (['light', 'dark'] as $theme) {
            $url = route('dashboard.teams.index', ['theme'=>$theme]);
            $response = $this->get($url)->assertOk()
                ->assertSee('class="ui-theme-switch"', false)
                ->assertSee('data-async-theme-choice="light"', false)
                ->assertSee('data-async-theme-choice="dark"', false)
                ->assertSee('data-atorit-icon="sun"', false)
                ->assertSee('data-atorit-icon="moon"', false)
                ->assertDontSee('data-async-theme-toggle', false);
            $this->assertMatchesRegularExpression('/data-async-theme-choice="'.$theme.'"[^>]*aria-current="true"/', $response->getContent());
            $this->get($url, ['X-Async-Fragment'=>'1'])->assertOk()
                ->assertDontSee('data-async-theme-choice=', false);
        }
    }

    public function test_team_editor_sections_preserve_create_and_edit_contracts(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $this->actingAs($owner)->get(route('dashboard.teams.create'))->assertOk()
            ->assertSee('data-team-identity-form', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertDontSee('data-editor-section="membership"', false)
            ->assertSee('id="team-create-wizard-step-0"', false)
            ->assertSee('id="team-create-wizard-step-2"', false)
            ->assertSee('data-optional-steps="[1]"', false)
            ->assertSee('data-editor-section="review"', false)
            ->assertSee('data-game-choice=', false)
            ->assertSee('ui-team-game-selector', false)
            ->assertSee('ui-team-create-preview-cover', false)
            ->assertDontSee('data-hero-variant=', false)
            ->assertSee('name="game_id"', false)
            ->assertDontSee('name="first_member_username"', false)
            ->assertSee('name="avatar"', false)->assertSee('name="cover"', false)
            ->assertSee('شما مالک و نخستین عضو تیم خواهید بود.')
            ->assertDontSee('در مرورگر باقی می‌مانند');
        $this->get(route('dashboard.teams.edit', $team->public_id), ['X-Async-Fragment'=>'1'])
            ->assertOk()->assertHeader('X-Async-Fragment', '1')
            ->assertSee('data-editor-section="identity"', false)
            ->assertSee('data-editor-section="media"', false)
            ->assertSee('data-editor-section="about"', false)
            ->assertDontSee('data-hero-variant=', false)
            ->assertSee('ui-team-editor-current', false)
            ->assertDontSee('data-wizard-panel=', false)
            ->assertDontSee('data-game-choice=', false)
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertDontSee('name="game_id"', false)
            ->assertDontSee('name="first_member_username"', false)
            ->assertSee('name="avatar"', false)->assertSee('name="cover"', false)
            ->assertDontSee('پس از پذیرش پیشنهاد ایجاد تیم، می‌توانید لوگو و کاور را اضافه کنید.');
    }

    public function test_team_editor_checks_render_text_without_inline_spinner(): void
    {
        foreach (['username', 'membership'] as $kind) {
            $html = \Illuminate\Support\Facades\Blade::render('<x-modern.forms.editor-check :kind="$kind" />', ['kind' => $kind]);

            $this->assertStringContainsString('role="status" aria-live="polite"', $html);
            $this->assertStringContainsString('x-text="checks[\''.$kind.'\'].message"', $html);
            $this->assertStringNotContainsString('ui-loading-indicator', $html);
            $this->assertStringNotContainsString('ui-loading-ring', $html);
        }
    }

    public function test_cover_is_optional_validated_and_public_only_through_visible_profile(): void
    {
        Storage::fake('public');
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $url = route('dashboard.teams.update', $team->public_id);
        $this->actingAs($owner)->patch($url, ['name'=>$team->name,
            'cover'=>UploadedFile::fake()->image('small.png', 100, 100)])
            ->assertRedirect()->assertSessionHasErrors('cover');
        $this->assertNull($team->fresh()->cover_path);
        $this->patch($url, ['name'=>$team->name,
            'cover'=>UploadedFile::fake()->image('cover.png', 900, 300)])->assertRedirect();
        $team->refresh();
        $old = $team->cover_path;
        $this->assertNotNull($old);
        Storage::disk('public')->assertExists($old);
        config(['teams.public_enabled'=>true]);
        $this->get(route('teams.public.show', $team->username))->assertOk()->assertSee('teams/covers/', false);
        $this->actingAs(User::findOrFail(Seeded::VERIFIED_ID))->patch($url, ['name'=>$team->name,'remove_cover'=>1])->assertNotFound();
        $this->assertSame($old, $team->fresh()->cover_path);
        $this->actingAs($owner)->patch($url, ['name'=>$team->name,'remove_cover'=>1,
            'cover'=>UploadedFile::fake()->image('conflict.png', 900, 300)])->assertRedirect()->assertSessionHasErrors('cover');
        $this->patch($url, ['name'=>$team->name,'cover'=>UploadedFile::fake()->image('replacement.png', 900, 300)])->assertRedirect();
        $new = $team->fresh()->cover_path;
        $this->assertNotSame($old, $new);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($new);
        $this->patch($url, ['name'=>$team->name,'remove_cover'=>1])->assertRedirect();
        $this->assertNull($team->fresh()->cover_path);
        Storage::disk('public')->assertMissing($new);
    }

    public function test_avatar_rejects_unsupported_files_and_non_owner_updates(): void
    {
        Storage::fake('public');
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $outsider = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Protected avatar team']);

        $this->actingAs($owner)->patch(route('dashboard.teams.update', $team->public_id), [
            'name' => $team->name,
            'avatar' => UploadedFile::fake()->create('payload.svg', 20, 'image/svg+xml'),
        ])->assertRedirect()->assertSessionHasErrors('avatar');
        $this->assertNull($team->fresh()->avatar_path);

        $this->actingAs($outsider)->patch(route('dashboard.teams.update', $team->public_id), [
            'name' => 'Unauthorized update', 'tagline' => 'Not allowed',
            'avatar' => UploadedFile::fake()->image('avatar.png'),
        ])->assertNotFound();
        $this->assertSame('Protected avatar team', $team->fresh()->name);
        $this->assertNull($team->fresh()->avatar_path);
    }

    public function test_membership_page_prioritizes_search_and_only_shows_id_fallback_when_needed(): void
    {
        config(['teams.public_enabled' => true]);
        $this->actingAs(User::findOrFail(Seeded::MEMBER_ID))
            ->get(route('dashboard.teams.membership.index'))->assertOk()
            ->assertSee('جستجو و انتخاب تیم')->assertSee('ناوبری عضویت')->assertSee('data-variant="pill"', false)
            ->assertDontSee('ورود شناسه تیم (روش جایگزین)')
            ->assertDontSee('شناسه را از صاحب تیم یا صفحه عمومی دریافت کنید.');
        config(['teams.public_enabled' => false]);
        $this->get(route('dashboard.teams.membership.index'))->assertOk()
            ->assertSee('ورود شناسه تیم (روش جایگزین)');
    }

    public function test_non_owner_and_disabled_feature_cannot_write(): void
    {
        $owner = User::findOrFail(Seeded::MEMBER_ID);
        $member = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $team->members()->attach($member->id, ['game_id' => $team->game_id]);
        $this->actingAs($member)->get(route('dashboard.teams.edit', $team->public_id))->assertNotFound();
        $this->patch(route('dashboard.teams.update', $team->public_id), ['name' => 'Forbidden'])->assertNotFound();
        config(['teams.dashboard_enabled' => false]);
        $this->actingAs($owner)->patch(route('dashboard.teams.update', $team->public_id), ['name' => 'Forbidden'])->assertNotFound();
        $this->assertDatabaseHas('teams', ['id' => $team->id, 'name' => $team->name]);
    }

    public function test_team_editor_preflight_is_authorized_and_read_only(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $game = \App\Models\Game::findOrFail(Seeded::GAME_ID);
        $game->forceFill(['teams_enabled' => true, 'publish' => 1])->save();
        $team = Team::factory()->for($owner, 'owner')->for($game)->create();
        $team->members()->attach($owner->id, ['game_id' => $game->id]);
        $url = route('dashboard.teams.preflight');
        $this->postJson($url, ['check' => 'username', 'username' => 'available-example'])->assertUnauthorized();
        $this->actingAs($owner)->postJson($url, ['check' => 'username', 'username' => $team->username])
            ->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->postJson($url, ['check' => 'username', 'username' => $team->username, 'team' => $team->public_id])
            ->assertOk()->assertJsonPath('ok', true);
        $this->postJson($url, ['check' => 'membership', 'game_id' => $game->id])
            ->assertUnprocessable()->assertJsonValidationErrors('game_id');
        $this->actingAs(User::findOrFail(Seeded::MEMBER_ID))
            ->postJson($url, ['check' => 'username', 'username' => $team->username, 'team' => $team->public_id])->assertNotFound();
        $this->assertDatabaseHas('teams', ['id' => $team->id, 'username' => $team->username]);
    }

    public function test_team_creation_validation_is_localized_and_field_scoped(): void
    {
        Storage::fake('public');
        $actor = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $game = \App\Models\Game::findOrFail(Seeded::GAME_ID);
        $game->forceFill(['teams_enabled' => true, 'publish' => 1])->save();
        $team = Team::factory()->for($actor, 'owner')->for($game)->create();
        $team->members()->attach($actor->id, ['game_id' => $game->id]);
        $team->members()->attach($member->id, ['game_id' => $game->id]);
        $url = route('dashboard.teams.store');
        $data = ['game_id' => $game->id, 'name' => 'Validation candidate'];
        $this->actingAs($actor)->postJson($url, $data)
            ->assertUnprocessable()->assertJsonValidationErrors('game_id')
            ->assertJsonPath('errors.game_id.0', 'در این بازی عضو تیم دیگری هستید. ابتدا وضعیت عضویت خود را تعیین کنید.');
        $this->postJson($url, $data + ['first_member_username' => $member->username])
            ->assertUnprocessable()->assertJsonValidationErrors('first_member_username')
            ->assertJsonPath('errors.first_member_username.0', 'ابتدا تیم خود را ایجاد کنید و سپس اعضا را دعوت کنید.');
        $this->postJson($url, $data + ['cover' => UploadedFile::fake()->image('small.png', 100, 100)])
            ->assertUnprocessable()->assertJsonPath('errors.cover.0', 'ابعاد کاور باید حداقل ۶۰۰ در ۲۰۰ و حداکثر ۶۰۰۰ در ۶۰۰۰ پیکسل باشد.');
        $this->postJson($url, $data + ['avatar' => UploadedFile::fake()->image('large.png')->size(2049)])
            ->assertUnprocessable()->assertJsonPath('errors.avatar.0', 'حجم لوگو نباید بیشتر از ۲ مگابایت باشد.');
        $this->postJson($url, $data + ['first_member_username' => $member->username,
            'avatar' => UploadedFile::fake()->image('logo.png')])
            ->assertUnprocessable()->assertJsonValidationErrors('first_member_username');
        $this->assertDatabaseMissing('teams', ['name' => 'Validation candidate']);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->from(route('dashboard.teams.create'))->post($url, $data)
            ->assertRedirect(route('dashboard.teams.create'))
            ->assertSessionHasErrors(['game_id' => 'در این بازی عضو تیم دیگری هستید. ابتدا وضعیت عضویت خود را تعیین کنید.']);
    }

    public function test_async_team_creation_returns_local_destination_and_localized_missing_game(): void
    {
        $actor = User::findOrFail(Seeded::ORGANIZER_ID);
        $game = \App\Models\Game::query()->findOrFail(Seeded::GAME_ID);
        $game->forceFill(['teams_enabled' => true, 'publish' => 1])->save();
        $url = route('dashboard.teams.store');
        $this->actingAs($actor)->get(route('dashboard.teams.create'))->assertOk()
            ->assertSee('data-team-create-status', false);
        $this->withHeader('X-Async-Form', '1')->postJson($url, ['name' => 'Async feedback team'])
            ->assertUnprocessable()->assertJsonPath('errors.game_id.0', 'بازی مورد نظر را انتخاب کنید.');
        $this->assertDatabaseMissing('teams', ['name' => 'Async feedback team']);
        $response = $this->postJson($url, ['game_id' => $game->id, 'name' => 'Async feedback team'])
            ->assertOk()->assertHeader('X-Async-Form', '1')
            ->assertJsonPath('notice', 'تیم شما ایجاد شد. اکنون می‌توانید اعضا را دعوت کنید.');
        $team = Team::query()->where('name', 'Async feedback team')->firstOrFail();
        $response->assertJsonPath('url', route('dashboard.teams.index', ['team' => $team->public_id], false));
        $this->assertDatabaseHas('team_memberships', ['team_id' => $team->id, 'user_id' => $actor->id]);
        $this->postJson($url, ['game_id' => $game->id, 'name' => 'Async feedback duplicate'])
            ->assertUnprocessable()->assertJsonValidationErrors('game_id');
        $this->assertDatabaseMissing('teams', ['name' => 'Async feedback duplicate']);
    }

    public function test_creation_uses_existing_service_and_checks_pro(): void
    {
        $actor = User::findOrFail(Seeded::ORGANIZER_ID);
        $game = \App\Models\Game::query()->findOrFail(Seeded::GAME_ID);
        $game->forceFill(['teams_enabled' => true, 'publish' => 1])->save();
        $this->actingAs($actor)->get(route('dashboard.teams.create'))->assertOk();
        $this->post(route('dashboard.teams.store'), ['game_id' => $game->id, 'name' => 'Created through dashboard'])
            ->assertRedirect();
        $team = Team::query()->where('name', 'Created through dashboard')->firstOrFail();
        $this->assertSame((int) $actor->id, (int) $team->owner_id);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $team->id, 'user_id' => $actor->id]);
        $this->actingAs(User::findOrFail(Seeded::MEMBER_ID))
            ->post(route('dashboard.teams.store'), ['game_id' => $game->id, 'name' => 'Forbidden creation'])->assertForbidden();
        $this->assertDatabaseMissing('teams', ['name' => 'Forbidden creation']);
    }

    public function test_dashboard_invitation_requires_recipient_and_is_private(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $outsider = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Private invite team']);
        $this->actingAs($owner)->post(route('dashboard.teams.membership.invite'), ['team' => $team->public_id, 'username' => $member->username])->assertRedirect();
        $id = \Illuminate\Support\Facades\DB::table('team_membership_requests')->where('team_id', $team->id)->value('id');
        $this->actingAs($outsider)->get(route('dashboard.teams.membership.index'))->assertOk()->assertDontSee('Private invite team');
        $this->post(route('dashboard.teams.membership.resolve'), ['request_id' => $id, 'accept' => 1])->assertNotFound();
        $this->actingAs($member)->get(route('dashboard.teams.membership.index'))->assertOk()->assertSee('Private invite team');
        $this->post(route('dashboard.teams.membership.resolve'), ['request_id' => $id, 'accept' => 1])->assertRedirect();
        $this->assertDatabaseHas('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id]);
    }

    public function test_invitation_reports_validation_error_for_unknown_username_without_creating_request(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $url = route('dashboard.teams.membership.index', ['team' => $team->public_id]);

        $this->actingAs($owner)->from($url)
            ->post(route('dashboard.teams.membership.invite'), [
                'team' => $team->public_id,
                'username' => 'no-such-team-member-987654321',
            ])
            ->assertRedirect($url)
            ->assertSessionHasErrors(['username']);

        $this->assertDatabaseMissing('team_membership_requests', ['team_id' => $team->id]);
    }

    public function test_invitation_recipient_error_is_field_scoped_and_can_be_retried(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $team->members()->attach($member->id, ['game_id' => $team->game_id]);
        $url = route('dashboard.teams.membership.invite');
        $this->actingAs($owner)->postJson($url, ['team' => $team->public_id, 'username' => $member->username])
            ->assertUnprocessable()->assertJsonValidationErrors('username')->assertJsonMissingValidationErrors('membership');
        $this->assertDatabaseMissing('team_membership_requests', ['team_id' => $team->id, 'user_id' => $member->id]);
        $this->post($url, ['team' => $team->public_id, 'username' => $other->username])
            ->assertRedirect(route('dashboard.teams.membership.index', ['team' => $team->public_id]));
        $this->assertDatabaseHas('team_membership_requests', ['team_id' => $team->id, 'user_id' => $other->id, 'status' => 'pending']);
    }

    public function test_invitation_confirms_creation_in_recipient_inbox_and_preserves_privacy(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $outsider = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Invitation feedback team']);

        $this->actingAs($owner)
            ->post(route('dashboard.teams.membership.invite'), [
                'team' => $team->public_id,
                'username' => $member->username,
            ])
            ->assertRedirect(route('dashboard.teams.membership.index', ['team' => $team->public_id]))
            ->assertSessionHas('team_notice');

        $this->assertDatabaseHas('team_membership_requests', [
            'team_id' => $team->id,
            'user_id' => $member->id,
            'kind' => 'invite',
            'status' => 'pending',
        ]);
        $this->actingAs($member)->get(route('dashboard.teams.membership.index'))
            ->assertOk()->assertSee('Invitation feedback team');
        $this->actingAs($outsider)->get(route('dashboard.teams.membership.index'))
            ->assertOk()->assertDontSee('Invitation feedback team');
    }

    public function test_invitation_notice_is_private_visible_in_inbox_and_response_is_persistent(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $outsider = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => '<b>Private invitation</b>']);
        $type = \App\Notifications\Team\TeamMembershipNotice::class;
        $invite = route('dashboard.teams.membership.invite');
        $payload = ['team' => $team->public_id, 'username' => $member->username];
        $this->actingAs($owner)->post($invite, $payload)->assertRedirect();
        $id = (int) \Illuminate\Support\Facades\DB::table('team_membership_requests')->where('team_id', $team->id)->value('id');
        $notice = $member->notifications()->where('type', $type)->firstOrFail();
        $this->assertSame('invite_received', $notice->data['kind']);
        $this->assertSame($id, $notice->data['request_id']);
        $this->assertStringContainsString('&lt;b&gt;Private invitation&lt;/b&gt;', $notice->data['text']);
        $this->assertStringNotContainsString('<b>Private invitation</b>', $notice->data['text']);
        $this->assertNull($notice->read_at);
        $this->postJson($invite, $payload)->assertUnprocessable();
        $this->assertSame(1, $member->notifications()->where('type', $type)->count());

        $this->actingAs($outsider)->getJson(route('dashboard.notifications.menu'))->assertOk()
            ->assertJsonMissing(['id' => $notice->id]);
        $this->postJson(route('dashboard.teams.membership.resolve'), ['request_id' => $id, 'accept' => 1])->assertNotFound();
        $this->actingAs($member)->getJson(route('dashboard.notifications.menu'))->assertOk()
            ->assertJsonFragment(['id' => $notice->id])->assertJsonFragment(['url' => $notice->data['url']]);
        $this->getJson(route('dashboard.notifications.ajax'))->assertOk()->assertJsonFragment(['id' => $notice->id]);
        $this->get($notice->data['url'])->assertOk()->assertSee('Private invitation');
        $this->post(route('dashboard.teams.membership.resolve'), ['request_id' => $id, 'accept' => 1])->assertRedirect();
        $this->postJson(route('dashboard.teams.membership.resolve'), ['request_id' => $id, 'accept' => 1])->assertUnprocessable();
        $this->assertSame(1, $owner->notifications()->where('type', $type)->where('data->kind', 'invite_accepted')->count());
        $this->assertSame(0, $outsider->notifications()->where('type', $type)->count());
        $this->actingAs($owner)->getJson(route('dashboard.notifications.menu'))->assertOk()
            ->assertJsonFragment(['title' => 'پذیرش دعوت تیم']);
    }

    public function test_dashboard_departure_preserves_last_member_and_manager_authority(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $team->members()->attach($member->id, ['game_id' => $team->game_id]);
        $this->actingAs($member)->postJson(route('dashboard.teams.membership.leave'), ['team' => $team->public_id])->assertUnprocessable();
        $this->post(route('dashboard.teams.membership.invite'), ['team' => $team->public_id, 'username' => $owner->username])->assertForbidden();
        $team->members()->attach($owner->id, ['game_id' => $team->game_id]);
        $this->actingAs($owner)->post(route('dashboard.teams.membership.kick'), ['team' => $team->public_id, 'member_id' => $member->id])->assertRedirect();
        $this->assertDatabaseMissing('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id]);
    }

    public function test_dashboard_membership_mode_and_request_use_domain_rules(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $this->actingAs($owner)->post(route('dashboard.teams.membership.configure'), [
            'team' => $team->public_id, 'mode' => 'approval', 'conditions' => ['min_age' => '', 'min_rank' => ''],
        ])->assertRedirect();
        $this->assertDatabaseHas('teams', ['id' => $team->id, 'membership_mode' => 'approval']);
        $this->actingAs($member)->post(route('dashboard.teams.membership.join'), ['team' => $team->public_id])->assertRedirect();
        $this->assertDatabaseHas('team_membership_requests', ['team_id' => $team->id, 'user_id' => $member->id, 'kind' => 'request', 'status' => 'pending']);
        $this->post(route('dashboard.teams.membership.configure'), ['team' => $team->public_id, 'mode' => 'open', 'conditions' => []])->assertForbidden();
    }

    public function test_incoming_membership_requests_are_visible_without_team_selection_and_scoped_by_permission(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $first = Team::factory()->for($owner, 'owner')->create(['name' => 'Inbox owned alpha']);
        $second = Team::factory()->for($owner, 'owner')->create(['name' => 'Inbox owned beta']);
        $foreign = Team::factory()->for($other, 'owner')->create(['name' => 'Inbox foreign']);
        $service = app(\App\Services\Team\TeamMembershipService::class);
        foreach ([$first, $second, $foreign] as $team) {
            $service->configure($team->owner, $team, 'approval');
            $team->refresh();
            $service->request($member, $team);
        }

        $url = route('dashboard.teams.membership.index');
        $this->actingAs($owner)->get($url)->assertOk()
            ->assertViewHas('incomingCount', 2)
            ->assertViewHas('requests', fn ($requests) => $requests->total() === 2)
            ->assertSee('Inbox owned alpha')->assertSee('Inbox owned beta')->assertDontSee('Inbox foreign');
        $filtered = route('dashboard.teams.membership.index', ['team' => $first->public_id]);
        $this->get($filtered)->assertOk()
            ->assertViewHas('incomingCount', 2)
            ->assertViewHas('requests', fn ($requests) => $requests->total() === 1 && $requests->first()->team_name === 'Inbox owned alpha');
        $this->get($url.'?team=')->assertOk()->assertViewHas('incomingCount', 2);

        $id = \Illuminate\Support\Facades\DB::table('team_membership_requests')->where('team_id', $first->id)->value('id');
        $this->post(route('dashboard.teams.membership.resolve'), [
            'request_id' => $id, 'accept' => 0, 'selected_team' => $first->public_id,
        ])->assertRedirect($filtered);
        $this->assertDatabaseHas('team_membership_requests', ['id' => $id, 'status' => 'rejected']);
        $this->get($url)->assertOk()->assertViewHas('incomingCount', 1);

        $this->actingAs($member)->get($url)->assertOk()->assertViewHas('incomingCount', 0);
        $this->get($filtered)->assertForbidden();
        $foreignId = \Illuminate\Support\Facades\DB::table('team_membership_requests')->where('team_id', $foreign->id)->value('id');
        $this->actingAs($owner)->post(route('dashboard.teams.membership.resolve'), [
            'request_id' => $foreignId, 'accept' => 0,
        ])->assertForbidden();

        $foreign->members()->attach($owner->id, ['game_id' => $foreign->game_id, 'captain_priority' => 1,
            'captain_permissions' => json_encode(['manage_membership'])]);
        $this->get($url)->assertOk()->assertViewHas('incomingCount', 2)->assertSee('Inbox foreign');
        $foreign->members()->updateExistingPivot($owner->id, ['captain_permissions' => json_encode(['publish_content'])]);
        $this->get($url)->assertOk()->assertViewHas('incomingCount', 1)->assertDontSee('Inbox foreign');
    }

    public function test_membership_navigation_separates_personal_and_management_actions(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Navigation test team']);
        $personal = route('dashboard.teams.membership.index');
        $management = route('dashboard.teams.membership.index', ['section' => 'management']);
        $this->actingAs($owner)->get($personal)->assertOk()
            ->assertSee('عضویت و دعوت‌نامه‌ها')->assertSee('دعوت‌نامه‌ها')
            ->assertSee('متقاضیان عضویت')->assertDontSee('invite-username');
        $this->get($management)->assertOk()
            ->assertSee('متقاضیان عضویت')->assertDontSee('id="my-requests"', false)
            ->assertDontSee('id="invitations"', false);
        $this->get(route('dashboard.teams.membership.index', ['team' => $team->public_id]))
            ->assertOk()->assertSee('invite-username')->assertSee('مدیریت اعضا')
            ->assertDontSee('id="my-requests"', false);
        $this->actingAs($member)->get($personal)->assertOk()->assertDontSee('متقاضیان عضویت');
        $this->get($management)->assertForbidden();
        $this->get($personal.'?section=invalid')->assertNotFound();
    }

    public function test_dashboard_rejects_new_creation_offers_and_preserves_legacy_rejection(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $game = \App\Models\Game::query()->findOrFail(Seeded::GAME_ID);
        $game->forceFill(['teams_enabled' => true, 'publish' => 1])->save();
        $this->actingAs($owner)->postJson(route('dashboard.teams.store'), [
            'game_id' => $game->id, 'name' => 'Consent team', 'first_member_username' => $member->username,
        ])->assertUnprocessable()->assertJsonValidationErrors('first_member_username');
        $this->assertDatabaseMissing('teams', ['name' => 'Consent team']);
        $this->assertDatabaseMissing('team_creation_offers', ['member_id' => $member->id, 'game_id' => $game->id]);
        $id = \Illuminate\Support\Facades\DB::table('team_creation_offers')->insertGetId([
            'owner_id' => $owner->id, 'member_id' => $member->id, 'game_id' => $game->id,
            'attributes' => json_encode(['name' => 'Consent team'], JSON_THROW_ON_ERROR),
            'status' => 'pending', 'expires_at' => now()->addDay(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->post(route('dashboard.teams.membership.resolveCreation'), ['offer_id' => $id, 'accept' => 1])->assertNotFound();
        $this->actingAs($member)->get(route('dashboard.teams.membership.index'))->assertOk()->assertSee('Consent team')->assertSee('این پیشنهاد دیگر قابل پذیرش نیست');
        $this->postJson(route('dashboard.teams.membership.resolveCreation'), ['offer_id' => $id, 'accept' => 1])->assertUnprocessable()->assertJsonValidationErrors('offer');
        $this->assertDatabaseHas('team_creation_offers', ['id' => $id, 'status' => 'pending']);
        $this->post(route('dashboard.teams.membership.resolveCreation'), ['offer_id' => $id, 'accept' => 0])->assertRedirect();
        $this->assertDatabaseHas('team_creation_offers', ['id' => $id, 'status' => 'rejected']);
        $this->assertDatabaseMissing('teams', ['name' => 'Consent team']);
    }

    public function test_membership_selectors_use_canonical_labels_and_preserve_conditions(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        \App\Models\Options::updateOrCreate(['key' => 'levels'], ['value' => json_encode(['سطح پیشرفته' => 20, 'سطح ابتدایی' => 0])]);
        $this->actingAs($owner)->post(route('dashboard.teams.membership.configure'), [
            'team' => $team->public_id, 'mode' => 'approval',
            'conditions' => ['min_level' => 1, 'country_id' => Seeded::COUNTRY_ID, 'province_id' => Seeded::PROVINCE_ID, 'gender' => 1],
        ])->assertRedirect();
        $this->get(route('dashboard.teams.membership.index', ['team' => $team->public_id]))
            ->assertOk()->assertSee('سطح ابتدایی')->assertSee('سطح پیشرفته')->assertSee('ایران')->assertSee('تهران')->assertSee('آقا')->assertSee('خانم');
        // MySQL JSON objects do not preserve application key ordering.
        $conditions = json_decode($team->fresh()->membership_conditions, true, 512, JSON_THROW_ON_ERROR);
        ksort($conditions);
        $this->assertSame(['country_id' => 1, 'gender' => 1, 'min_level' => 1, 'province_id' => 1], $conditions);
        $this->postJson(route('dashboard.teams.membership.configure'), [
            'team' => $team->public_id, 'mode' => 'approval', 'conditions' => ['min_level' => 3],
        ])->assertUnprocessable();
    }

    public function test_dashboard_captain_assignment_is_owner_only_and_versioned(): void
    {
        $owner = User::findOrFail(Seeded::MEMBER_ID);
        $member = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $team->members()->attach($member->id, ['game_id' => $team->game_id]);
        $this->actingAs($owner)->get(route('dashboard.teams.captains.index', ['team' => $team->public_id]))
            ->assertOk()->assertSee($member->username)->assertSee('مدیریت عضویت')
            ->assertSee('اختیارات مالی')->assertSee('id="captains-confirm"', false)
            ->assertSee('name="slots[1][permissions][]"', false)->assertSee('name="revision"', false);
        $payload = ['team' => $team->public_id, 'revision' => 0, 'slots' => [
            1 => ['user_id' => $member->id, 'permissions' => ['manage_membership']],
            2 => ['user_id' => null], 3 => ['user_id' => null],
        ]];
        $this->post(route('dashboard.teams.captains.update'), $payload)->assertRedirect();
        $this->assertDatabaseHas('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id, 'captain_priority' => 1]);
        $this->assertDatabaseCount('team_captain_revisions', 1);
        $this->postJson(route('dashboard.teams.captains.update'), $payload)->assertUnprocessable();
        $this->assertDatabaseCount('team_captain_revisions', 1);
        $payload['revision'] = app(\App\Services\Team\TeamCaptainService::class)->revision($team);
        $this->actingAs($member)->post(route('dashboard.teams.captains.update'), $payload)->assertNotFound();
        $this->actingAs($owner);
        $payload['slots'][1]['permissions'] = ['withdraw'];
        $this->postJson(route('dashboard.teams.captains.update'), $payload)->assertUnprocessable();
        $payload['slots'][1] = ['user_id' => null];
        $this->post(route('dashboard.teams.captains.update'), $payload)->assertRedirect();
        $this->assertDatabaseHas('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id, 'captain_priority' => null]);
        $this->assertDatabaseCount('team_captain_revisions', 2);
    }

    public function test_dashboard_transfer_requires_acknowledgement_and_private_otp(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        \Illuminate\Support\Facades\DB::table('users')->where('id', $member->id)->update(['phone_verified_at' => now()]);
        $member->refresh();
        $source = Team::factory()->for($owner, 'owner')->create(['name' => 'Transfer source']);
        $target = Team::factory()->for($source->game)->for($owner, 'owner')->create(['name' => 'Transfer target']);
        $source->members()->attach([$owner->id, $member->id], ['game_id' => $source->game_id]);
        app(\App\Services\Team\TeamMembershipService::class)->configure($owner, $target, 'open');
        $code = null;
        $this->mock(\App\Services\Team\TeamTransferSms::class, function ($mock) use (&$code) {
            $mock->shouldReceive('send')->once()->andReturnUsing(function ($phone, $otp) use (&$code) {
                $code = $otp;
            });
        });
        $this->actingAs($member)->post(route('dashboard.teams.membership.join'), ['team' => $target->public_id])
            ->assertRedirect(route('dashboard.teams.transfer.index', ['target' => $target->public_id]));
        $this->get(route('dashboard.teams.transfer.index', ['target' => $target->public_id]))
            ->assertOk()->assertSee('Transfer source')->assertSee('Transfer target')
            ->assertSee('aria-current="step"', false)->assertSee('name="acknowledge"', false);
        $this->postJson(route('dashboard.teams.transfer.issue'), ['target' => $target->public_id])->assertUnprocessable();
        $this->post(route('dashboard.teams.transfer.issue'), ['target' => $target->public_id, 'acknowledge' => 1])->assertRedirect();
        $id = \Illuminate\Support\Facades\DB::table('team_membership_transfers')->where('user_id', $member->id)->value('id');
        $this->assertDatabaseHas('team_memberships', ['team_id' => $source->id, 'user_id' => $member->id]);
        $this->actingAs(User::findOrFail(Seeded::VERIFIED_ID))->get(route('dashboard.teams.transfer.index'))->assertOk()->assertDontSee('Transfer source');
        $this->post(route('dashboard.teams.transfer.confirm'), ['transfer_id' => $id, 'code' => $code])->assertNotFound();
        $this->actingAs($member)->post(route('dashboard.teams.transfer.confirm'), ['transfer_id' => $id, 'code' => '000000'])
            ->assertRedirect()->assertSessionHasErrors('transfer')->assertSessionMissing('_old_input.code');
        $this->post(route('dashboard.teams.transfer.confirm'), ['transfer_id' => $id, 'code' => $code])->assertRedirect();
        $this->assertDatabaseMissing('team_memberships', ['team_id' => $source->id, 'user_id' => $member->id]);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $target->id, 'user_id' => $member->id]);
        $this->assertDatabaseHas('team_membership_transfers', ['id' => $id, 'status' => 'completed', 'code_digest' => null]);
    }

    public function test_dashboard_ownership_requires_two_private_confirmations(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $recipient = User::findOrFail(Seeded::MEMBER_ID);
        $outsider = User::findOrFail(Seeded::VERIFIED_ID);
        \Illuminate\Support\Facades\DB::table('users')->whereIn('id', [$owner->id, $recipient->id])->update(['phone_verified_at' => now()]);
        $owner->refresh();
        $recipient->refresh();
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Private ownership transfer']);
        $team->members()->attach([$owner->id, $recipient->id], ['game_id' => $team->game_id]);
        $codes = [];
        $this->mock(\App\Services\Team\TeamOwnershipSms::class, function ($mock) use (&$codes) {
            $mock->shouldReceive('send')->twice()->andReturnUsing(function ($phone, $code, $side) use (&$codes) {
                $codes[$side] = $code;
            });
        });
        $this->actingAs($owner)->get(route('dashboard.teams.ownership.index', ['team' => $team->public_id]))
            ->assertOk()->assertSee($recipient->username)->assertSee('aria-current="step"', false)
            ->assertSee('name="recipient_id"', false)->assertSee('name="acknowledge"', false);
        $payload = ['team' => $team->public_id, 'recipient_id' => $recipient->id];
        $this->postJson(route('dashboard.teams.ownership.issue'), $payload)->assertUnprocessable();
        $this->post(route('dashboard.teams.ownership.issue'), $payload + ['acknowledge' => 1])->assertRedirect();
        $id = \Illuminate\Support\Facades\DB::table('team_ownership_transfers')->where('team_id', $team->id)->value('id');
        $this->actingAs($outsider)->get(route('dashboard.teams.ownership.index'))->assertOk()->assertDontSee('Private ownership transfer');
        $this->post(route('dashboard.teams.ownership.confirm'), ['transfer_id' => $id, 'code' => $codes['owner']])->assertNotFound();
        $this->actingAs($owner)->post(route('dashboard.teams.ownership.confirm'), ['transfer_id' => $id, 'code' => $codes['owner']])->assertRedirect();
        $this->assertEquals($owner->id, $team->fresh()->owner_id);
        $this->actingAs($recipient)->get(route('dashboard.teams.ownership.index'))->assertOk()->assertSee('Private ownership transfer')->assertSee('ownership-cancel-'.$id)->assertSee('autocomplete="one-time-code"', false);
        $this->post(route('dashboard.teams.ownership.confirm'), ['transfer_id' => $id, 'code' => $codes['owner']])
            ->assertRedirect()->assertSessionHasErrors('ownership')->assertSessionMissing('_old_input.code');
        $this->post(route('dashboard.teams.ownership.confirm'), ['transfer_id' => $id, 'code' => $codes['recipient']])->assertRedirect();
        $this->assertEquals($recipient->id, $team->fresh()->owner_id);
        $this->assertEquals($owner->id, $team->fresh()->creator_id);
        $this->assertDatabaseHas('team_ownership_transfers', ['id' => $id, 'status' => 'completed', 'owner_code_digest' => null, 'recipient_code_digest' => null]);
    }

    public function test_transfer_preview_without_current_membership_redirects_to_safe_page(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        app(\App\Services\Team\TeamMembershipService::class)->configure($owner, $team, 'open');
        $this->actingAs($member)->get(route('dashboard.teams.transfer.index', ['target' => $team->public_id]))
            ->assertRedirect(route('dashboard.teams.transfer.index'))->assertSessionHasErrors('transfer');
        $this->get(route('dashboard.teams.transfer.index'))->assertOk();
    }

    public function test_public_team_directory_is_opt_in_and_excludes_hidden_teams(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $active = Team::factory()->for($owner, 'owner')->create(['name' => 'Public Alpha']);
        $active->members()->attach($member->id, ['game_id' => $active->game_id]);
        $hidden = Team::factory()->for($owner, 'owner')->create(['name' => 'Hidden Beta', 'lifecycle_status' => 'suspended']);
        $this->get(route('teams.public.index'))->assertNotFound();
        config(['teams.public_enabled' => true]);
        $this->get(route('teams.public.index'))->assertOk()->assertSee('Public Alpha')->assertDontSee('Hidden Beta')
            ->assertSee('modern-public modern-glass"', false)->assertSee('ui-public-team-grid', false)
            ->assertSee('ui-public-team-card', false)->assertSee('ui-glass-filter-bar', false)
            ->assertSee('ui-public-header', false)->assertSee('ui-public-footer', false)
            ->assertDontSee('class="ui-hero"', false);
        $this->get(route('teams.public.index'))->assertSee('href="'.route('teams.public.show', $active->username).'"', false);
        $this->get(route('teams.public.index', ['q' => 'Beta']))->assertOk()->assertDontSee('Public Alpha')->assertDontSee('Hidden Beta');
        $this->get(route('teams.public.show', $active->username))->assertOk()->assertDontSee($member->username)->assertDontSee((string) $member->phone)
            ->assertSee('modern-public modern-glass"', false)->assertSee('ui-public-profile-hero', false)
            ->assertSee('data-hero-variant="immersive"', false)->assertSee('ui-profile-scoreboard', false)
            ->assertSee('data-dynamic-tabs', false)->assertSee('data-hero-summary="overlay"', false)->assertSee('data-follow-presentation="heart"', false)
            ->assertSee('ui-public-profile-overview', false)
            ->assertSee('<h1 class="ui-profile-title"><bdi>Public Alpha</bdi></h1>', false)
            ->assertDontSee('id="posts"', false)->assertDontSee('id="members"', false)
            ->assertDontSee('class="ui-hero"', false);
        $this->get(route('teams.public.show', ['publicId'=>$active->username, 'tab'=>'members']))->assertOk()
            ->assertSee($member->username)->assertDontSee((string) $member->phone)->assertSee('id="members"', false)->assertDontSee('id="posts"', false);
        $this->get(route('teams.public.show', ['publicId'=>$active->username, 'tab'=>'posts']))->assertOk()->assertSee('id="posts"', false)->assertDontSee('id="members"', false);
        $this->get(route('teams.public.show', $hidden->username))->assertNotFound();
        $active->game()->update(['teams_enabled' => false]);
        $this->get(route('teams.public.show', $active->username))->assertNotFound();
    }

    public function test_dashboard_public_link_uses_username_and_opens_public_profile_for_guest_owner_and_member(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Shareable public team']);
        $team->members()->attach($member->id, ['game_id' => $team->game_id]);
        config(['teams.public_enabled' => true]);

        $publicUrl = route('teams.public.show', $team->username);
        $dashboardUrl = route('dashboard.teams.index', ['team' => $team->public_id]);
        $this->assertSame('/teams/'.$team->username, parse_url($publicUrl, PHP_URL_PATH));
        $this->assertNotSame('/teams/'.$team->public_id, parse_url($publicUrl, PHP_URL_PATH));
        $this->assertNotSame('/teams/'.$team->id, parse_url($publicUrl, PHP_URL_PATH));

        foreach ([$owner, $member] as $viewer) {
            $this->actingAs($viewer)->get($dashboardUrl)->assertOk()
                ->assertSee('href="'.$publicUrl.'"', false)
                ->assertDontSee('صفحه عمومی تیم در حال حاضر در دسترس نیست.');
        }

        $this->app['auth']->forgetGuards();
        $this->get($publicUrl)->assertOk()->assertSee('Shareable public team');
    }

    public function test_unavailable_public_link_is_replaced_with_status_and_stays_404(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Unavailable public team']);
        $dashboardUrl = route('dashboard.teams.index', ['team' => $team->public_id]);
        $publicUrl = route('teams.public.show', $team->username);

        config(['teams.public_enabled' => false]);
        $this->actingAs($owner)->get($dashboardUrl)->assertOk()
            ->assertDontSee('href="'.$publicUrl.'"', false)
            ->assertSee('صفحه عمومی تیم در حال حاضر در دسترس نیست.');
        $this->get($publicUrl)->assertNotFound();

        config(['teams.public_enabled' => true]);
        $team->forceFill(['lifecycle_status' => 'suspended'])->save();
        $this->actingAs($owner)->get($dashboardUrl)->assertOk()
            ->assertDontSee('href="'.$publicUrl.'"', false)
            ->assertSee('صفحه عمومی تیم در حال حاضر در دسترس نیست.');
        $this->get($publicUrl)->assertNotFound();

        $team->forceFill(['lifecycle_status' => 'active'])->save();
        $team->game()->update(['publish' => 0]);
        $this->actingAs($owner)->get($dashboardUrl)->assertOk()
            ->assertDontSee('href="'.$publicUrl.'"', false)
            ->assertSee('صفحه عمومی تیم در حال حاضر در دسترس نیست.');
        $this->get($publicUrl)->assertNotFound();
    }

    public function test_owner_can_create_and_rename_username_with_canonical_and_direct_301_redirects(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $game = \App\Models\Game::factory()->teamsEnabled()->create();
        config(['teams.public_enabled' => true]);

        $this->actingAs($owner)->post(route('dashboard.teams.store'), [
            'game_id' => $game->id,
            'name' => 'Public team',
            'username' => '  Public_Team  ',
        ])->assertRedirect();
        $team = Team::query()->where('username', 'public_team')->firstOrFail();
        $this->assertSame('public_team', $team->username);
        $this->assertDatabaseHas('team_usernames', ['team_id' => $team->id, 'username' => 'public_team']);

        $publicUrl = route('teams.public.show', 'public_team');
        $this->get($publicUrl)->assertOk()
            ->assertSee('Public team')
            ->assertSee('<link rel="canonical" href="'.$publicUrl.'">', false);

        $ulidUrl = route('teams.public.show', $team->public_id);
        $this->get($ulidUrl)->assertStatus(301)->assertRedirect($publicUrl)
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Pragma', 'no-cache')
            ->assertHeader('Expires', '0');

        $this->actingAs($owner)->patch(route('dashboard.teams.update', $team->public_id), [
            'name' => 'Public team',
            'username' => 'renamed_team',
        ])->assertRedirect(route('dashboard.teams.index', ['team' => $team->public_id]));
        $team->refresh();
        $this->assertSame('renamed_team', $team->username);
        $renamedUrl = route('teams.public.show', 'renamed_team');
        $this->get($publicUrl)->assertStatus(301)->assertRedirect($renamedUrl);
        $this->get($ulidUrl)->assertStatus(301)->assertRedirect($renamedUrl);
        $this->get($renamedUrl)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$renamedUrl.'">', false);

        $this->actingAs($owner)->patch(route('dashboard.teams.update', $team->public_id), [
            'name' => 'Public team',
            'username' => 'final_team',
        ])->assertRedirect();
        $finalUrl = route('teams.public.show', 'final_team');
        $this->get($publicUrl)->assertStatus(301)->assertRedirect($finalUrl);
        $this->get($renamedUrl)->assertStatus(301)->assertRedirect($finalUrl);
        $this->get($ulidUrl)->assertStatus(301)->assertRedirect($finalUrl);

        $this->actingAs($owner)->patch(route('dashboard.teams.update', $team->public_id), [
            'name' => 'Public team',
            'username' => 'public_team',
        ])->assertRedirect();
        $this->get($renamedUrl)->assertStatus(301)->assertRedirect($publicUrl);
        $this->get($finalUrl)->assertStatus(301)->assertRedirect($publicUrl);
        $this->get($ulidUrl)->assertStatus(301)->assertRedirect($publicUrl);
        $this->get($publicUrl)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$publicUrl.'">', false);
        $this->assertDatabaseHas('team_usernames', ['team_id' => $team->id, 'username' => 'public_team']);
        $this->assertDatabaseHas('team_usernames', ['team_id' => $team->id, 'username' => 'renamed_team']);
        $this->assertDatabaseHas('team_usernames', ['team_id' => $team->id, 'username' => 'final_team']);

        $otherOwner = User::findOrFail(Seeded::VERIFIED_ID);
        $other = Team::factory()->for($otherOwner, 'owner')->create(['username' => 'other_team']);
        $this->actingAs($otherOwner)->patch(route('dashboard.teams.update', $other->public_id), [
            'name' => $other->name,
            'username' => 'renamed_team',
        ])->assertSessionHasErrors('username');
        $this->assertSame('other_team', $other->fresh()->username);
    }

    public function test_username_redirects_preserve_visibility_restrictions(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Visibility team', 'username' => 'visible_team']);
        app(TeamService::class)->update($owner, $team, ['username' => 'hidden_team']);
        $team->refresh();
        config(['teams.public_enabled' => true]);

        $current = route('teams.public.show', 'hidden_team');
        $historical = route('teams.public.show', 'visible_team');
        $ulid = route('teams.public.show', $team->public_id);
        $this->get($current)->assertOk();
        $this->get($historical)->assertStatus(301)->assertRedirect($current);
        $this->get($ulid)->assertStatus(301)->assertRedirect($current);

        $team->forceFill(['lifecycle_status' => 'suspended'])->save();
        $this->get($current)->assertNotFound();
        $this->get($historical)->assertNotFound();
        $this->get($ulid)->assertNotFound();

        $team->forceFill(['lifecycle_status' => 'active'])->save();
        $team->game()->update(['publish' => 0]);
        $this->get($current)->assertNotFound();
        $this->get($historical)->assertNotFound();
        $this->get($ulid)->assertNotFound();

        $team->game()->update(['publish' => 1, 'teams_enabled' => false]);
        $this->get($current)->assertNotFound();
        $this->get($historical)->assertNotFound();
        $this->get($ulid)->assertNotFound();

        $team->game()->update(['teams_enabled' => true]);
        config(['teams.public_enabled' => false]);
        $this->get($current)->assertNotFound();
        $this->get($historical)->assertNotFound();
        $this->get($ulid)->assertNotFound();
    }

    public function test_legacy_team_without_username_redirects_ulid_to_generated_username(): void
    {
        $game = \App\Models\Game::factory()->teamsEnabled()->create();
        $publicId = (string) Str::ulid();
        $id = \Illuminate\Support\Facades\DB::table('teams')->insertGetId([
            'public_id' => $publicId,
            'game_id' => $game->id,
            'owner_id' => Seeded::ORGANIZER_ID,
            'creator_id' => Seeded::ORGANIZER_ID,
            'name' => 'Legacy public team',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        config(['teams.public_enabled' => true]);

        $response = $this->get(route('teams.public.show', $publicId));
        $response->assertStatus(301);
        $location = $response->headers->get('Location');
        $username = basename((string) parse_url((string) $location, PHP_URL_PATH));
        $this->assertMatchesRegularExpression('/\Ateam-[a-z0-9]{8}\z/', $username);
        $this->assertDatabaseHas('teams', ['id' => $id, 'username' => $username]);
        $this->assertDatabaseHas('team_usernames', ['team_id' => $id, 'username' => $username]);
        $this->get($location)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$location.'">', false);
    }

    public function test_username_form_is_rendered_and_dashboard_rejects_duplicate_username(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $game = \App\Models\Game::factory()->teamsEnabled()->create();
        $this->actingAs($owner)->get(route('dashboard.teams.create'))->assertOk()
            ->assertSee('name="username"', false)
            ->assertSee('نام کاربری عمومی تیم');

        $this->actingAs($owner)->post(route('dashboard.teams.store'), [
            'game_id' => $game->id,
            'name' => 'Form team',
            'username' => '',
        ])->assertRedirect();
        $team = Team::query()->where('name', 'Form team')->firstOrFail();
        $this->assertMatchesRegularExpression('/\Ateam-[a-z0-9]{8}\z/', $team->username);
        $this->actingAs($owner)->get(route('dashboard.teams.edit', $team->public_id))->assertOk()
            ->assertSee('value="'.$team->username.'"', false);

        $otherGame = \App\Models\Game::factory()->teamsEnabled()->create();
        $this->actingAs($owner)->from(route('dashboard.teams.create'))->post(route('dashboard.teams.store'), [
            'game_id' => $otherGame->id,
            'name' => 'Duplicate form team',
            'username' => $team->username,
        ])->assertRedirect(route('dashboard.teams.create'))->assertSessionHasErrors('username');
        $this->assertDatabaseMissing('teams', ['name' => 'Duplicate form team']);
    }

    public function test_public_directory_accepts_empty_filters_and_rejects_invalid_values(): void
    {
        config(['teams.public_enabled' => true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Filter target alpha']);
        $url = route('teams.public.index');

        foreach (['?q=&game=', '?q=Filter+target&game=', '?q=&game='.$team->game_id, '?q=%20&game='] as $query) {
            $this->get($url.$query)->assertOk()->assertSee('Filter target alpha');
        }
        $this->get($url.'?q=Unmatched+name&game=')->assertOk()->assertDontSee('Filter target alpha');
        foreach (['?q%5B%5D=invalid', '?game%5B%5D=1', '?game=0', '?game=invalid'] as $query) {
            $this->get($url.$query)->assertNotFound();
        }
    }

    public function test_admin_team_pages_use_the_shared_shell_without_changing_public_or_personal_layouts(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $admin = User::findOrFail(Seeded::GOD_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Shell integration team']);
        $this->actingAs($admin);

        foreach ([
            route('admin.teams.index'),
            route('admin.teams.settings'),
            route('admin.teams.show', $team->public_id),
        ] as $url) {
            $response = $this->get($url)->assertOk()
                ->assertSee('class="ui-admin-shell"', false)
                ->assertSee('aria-label="مسیر راهنما"', false)
                ->assertSee('href="'.route('admin.home').'"', false)
                ->assertSee('href="'.route('admin.users.all').'"', false)
                ->assertSee('href="'.route('admin.financial.all').'"', false)
                ->assertSee('/build-modern/assets/app-test.js', false)
                ->assertDontSee('/assets/admin/plugins/', false)
                ->assertDontSee('/assets/admin/js/', false);
            $this->assertMatchesRegularExpression('/<li\s+data-nav-id="teams"\s+data-active="true"\s*>/', $response->getContent());
            $this->assertTrue($response->baseResponse->headers->hasCacheControlDirective('private'));
            $this->assertTrue($response->baseResponse->headers->hasCacheControlDirective('no-store'));
        }

        $this->get(route('admin.teams.index'))->assertOk()
            ->assertSee('href="'.route('admin.teams.settings').'"', false);
        $this->get(route('admin.teams.settings'))->assertOk()
            ->assertSee('action="'.route('admin.teams.settings.save').'"', false);
        $this->get(route('admin.teams.show', $team->public_id))->assertOk()
            ->assertSee('Shell integration team')
            ->assertSee('action="'.route('admin.teams.lifecycle', $team->public_id).'"', false);
        $this->assertStringContainsString('href="'.route('admin.teams.index').'"', view('admin.layouts.sidemenu')->render());

        $this->actingAs($owner)->get(route('dashboard.teams.index'))->assertOk()
            ->assertDontSee('class="ui-admin-shell"', false)
            ->assertDontSee('data-nav-id="teams"', false);
        config(['teams.public_enabled' => true]);
        $this->get(route('teams.public.index'))->assertOk()
            ->assertDontSee('class="ui-admin-shell"', false);
    }

    public function test_admin_directory_and_settings_accept_empty_filters_but_reject_invalid_values(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Admin filter target']);
        $this->actingAs(User::findOrFail(Seeded::GOD_ID));
        $url = route('admin.teams.index');

        foreach (['?q=&game=&status=', '?q=Admin+filter&game=&status=', '?q=&game='.$team->game_id.'&status=', '?q=&game=&status=active'] as $query) {
            $this->get($url.$query)->assertOk()->assertSee('Admin filter target');
        }
        $this->get($url.'?q=&game=&status=suspended')->assertOk()->assertDontSee('Admin filter target');
        foreach (['?q%5B%5D=invalid', '?game%5B%5D=1', '?status%5B%5D=active', '?status=invalid', '?game=0'] as $query) {
            $this->get($url.$query)->assertNotFound();
        }

        $settings = route('admin.teams.settings');
        $this->get($settings.'?game=')->assertOk()->assertViewHas('game', null);
        $this->get($settings.'?game=%20')->assertOk()->assertViewHas('game', null);
        $this->get($settings.'?game='.$team->game_id)->assertOk();
        $this->get($settings.'?game%5B%5D=1')->assertNotFound();
        $this->get($settings.'?game=invalid')->assertNotFound();
    }

    public function test_public_join_returns_to_team_and_personal_request_history_is_private(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Personal request target', 'username' => 'personal-request-target', 'membership_mode' => 'approval']);
        config(['teams.public_enabled' => true]);
        $public = route('teams.public.show', $team->username);
        $inbox = route('dashboard.teams.membership.index');
        $this->actingAs($member)->from($public)->post(route('dashboard.teams.membership.join'), [
            'team' => $team->public_id, 'from_public' => 1,
        ])->assertRedirect($public)->assertSessionHas('team_notice', 'درخواست عضویت ارسال شد.');
        $this->get($public)->assertOk()->assertSee('مشاهده وضعیت درخواست')
            ->assertSee($inbox.'#my-requests', false)->assertDontSee('ارسال درخواست عضویت');
        $this->get($inbox)->assertOk()->assertSee('درخواست‌های من')
            ->assertSee('Personal request target')->assertSee('در انتظار بررسی')
            ->assertDontSee('ادامه تغییر تیم');
        $id = \Illuminate\Support\Facades\DB::table('team_membership_requests')->where('team_id', $team->id)->value('id');
        $this->actingAs($other)->get($inbox)->assertOk()
            ->assertViewHas('outgoing', fn ($outgoing) => $outgoing->total() === 0)
            ->assertDontSee('Personal request target');
        $this->actingAs($owner)->post(route('dashboard.teams.membership.resolve'), [
            'request_id' => $id, 'accept' => 0,
        ])->assertRedirect();
        $this->actingAs($member)->get($inbox)->assertOk()->assertSee('Personal request target')->assertSee('رد شده');
    }

    public function test_public_join_json_contract_preserves_native_redirects_and_access_checks(): void
    {
        config(['teams.public_enabled' => true, 'teams.dashboard_enabled' => true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create([
            'membership_mode' => 'approval', 'name' => 'Async join request',
        ]);
        $join = route('dashboard.teams.membership.join');
        $this->actingAs($member)->postJson($join, ['from_public' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors(['team']);
        $this->postJson($join, ['team' => str_repeat('0', 26), 'from_public' => 1])->assertNotFound();
        $response = $this->postJson($join, ['team' => $team->public_id, 'from_public' => 1])
            ->assertOk()->assertJsonPath('notice', 'درخواست عضویت ارسال شد.')
            ->assertJsonPath('label', 'مشاهده وضعیت درخواست')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame(route('dashboard.teams.membership.index').'#my-requests', $response->json('url'));
        $this->assertDatabaseHas('team_membership_requests', [
            'team_id' => $team->id, 'user_id' => $member->id, 'status' => 'pending',
        ]);
    }

    public function test_public_directory_searches_username_without_bypassing_visibility(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        Team::factory()->for($owner, 'owner')->create(['name' => 'Visible search result', 'username' => 'lookup-visible']);
        Team::factory()->for($owner, 'owner')->create(['name' => 'Hidden search result', 'username' => 'lookup-hidden', 'lifecycle_status' => 'suspended']);
        config(['teams.public_enabled' => true]);
        $this->get(route('teams.public.index', ['q' => 'lookup']))->assertOk()
            ->assertSee('Visible search result')->assertDontSee('Hidden search result');
    }

    public function test_public_membership_state_is_private_to_the_signed_in_visitor(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['membership_mode' => 'approval']);
        $team->members()->attach($owner->id, ['game_id' => $team->game_id]);
        config(['teams.public_enabled' => true]);
        $url = route('teams.public.show', $team->username);
        $this->get($url)->assertOk()->assertSee('ورود برای عضویت');
        \Illuminate\Support\Facades\DB::table('team_membership_requests')->insert([
            'team_id' => $team->id, 'user_id' => $member->id, 'actor_id' => $member->id,
            'kind' => 'request', 'status' => 'pending', 'expires_at' => now()->addDay(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($member)->get($url)->assertOk()
            ->assertSee('درخواست عضویت شما در انتظار بررسی است.')->assertDontSee('ارسال درخواست عضویت');
        $this->actingAs($other)->get($url)->assertOk()
            ->assertSee('ارسال درخواست عضویت')->assertDontSee('درخواست عضویت شما در انتظار بررسی است.');
        $this->actingAs($owner)->get($url)->assertOk()->assertSee('ورود به پنل تیم');
    }

    public function test_content_without_team_shows_scoped_picker_and_preserves_access_guards(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $owned = Team::factory()->for($owner, 'owner')->create(['name'=>'Content picker owned']);
        $joined = Team::factory()->for($other, 'owner')->create(['name'=>'Content picker joined']);
        $foreign = Team::factory()->for($other, 'owner')->create(['name'=>'Content picker foreign']);
        $joined->members()->attach($owner->id, ['game_id'=>$joined->game_id]);
        $url = route('dashboard.teams.content.index', ['theme'=>'dark']);
        foreach ([[], ['X-Async-Fragment'=>'1']] as $headers) {
            $this->actingAs($owner)->get($url, $headers)->assertOk()
                ->assertSee('انتخاب تیم')->assertSee($owned->name)->assertSee($joined->name)
                ->assertDontSee($foreign->name)->assertDontSee('id="publish-post"', false)
                ->assertSee(route('dashboard.teams.content.index', ['team'=>$owned->public_id,'theme'=>'dark']));
        }
        $this->get(route('dashboard.teams.content.index', ['team'=>$foreign->public_id]))->assertForbidden();
        $this->get(route('dashboard.teams.content.index', ['team'=>'not-a-team']))->assertNotFound();
        $this->get(route('dashboard.teams.content.index', ['team'=>['invalid']]))->assertNotFound();
        $empty = User::factory()->create([
            'username'=>'empty-content-'.Str::lower(Str::random(10)),
            'type'=>\App\Enums\UserTypes::USER->value,
            'inactive'=>0,
            'code_melli'=>'',
            'cart_number'=>'',
        ])->refresh();
        $this->actingAs($empty)->get($url, ['X-Async-Fragment'=>'1'])->assertOk()
            ->assertHeader('X-Async-Fragment','1')->assertSee('تیم فعالی برای مشاهده محتوا ندارید.')
            ->assertDontSee($owned->name)->assertDontSee($foreign->name);
    }

    public function test_team_sidebar_reuses_shared_account_summary_and_pro_without_fragment_leakage(): void
    {
        $viewer = User::findOrFail(Seeded::ORGANIZER_ID);
        $this->actingAs($viewer);
        $url = route('dashboard.teams.index');
        $response = $this->get($url)->assertOk()
            ->assertSee('ui-public-sidebar ui-team-global-menu', false)
            ->assertSee('id="team-account-drawer"', false)
            ->assertSee('data-wallet-link="cash"', false)
            ->assertSee('data-wallet-link="gift"', false)
            ->assertSee('ui-sidebar-navigation-card', false)
            ->assertSee('ui-sidebar-logout', false)
            ->assertSee('ui-sidebar-pro', false)
            ->assertSee('data-async-dashboard-nav', false);
        $this->assertSame(2, substr_count($response->getContent(), 'class="ui-public-account-summary"'));
        $this->get($url, ['X-Async-Fragment'=>'1'])->assertOk()
            ->assertDontSee('ui-public-account-summary', false)
            ->assertDontSee('data-wallet-link=', false)
            ->assertDontSee('ui-sidebar-pro', false)
            ->assertDontSee('id="team-account-drawer"', false);
    }

    public function test_content_permissions_revocation_and_history(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $team->members()->attach([$owner->id, $member->id], ['game_id' => $team->game_id]);
        config(['teams.public_enabled' => true]);
        $payload = ['team' => $team->public_id];
        $this->actingAs($owner)->get(route('dashboard.teams.content.index', ['team'=>$team->public_id,'theme'=>'dark']))->assertOk()
            ->assertSee('data-theme="dark"', false)->assertSee('id="publish-post"', false)->assertSee('id="publish-permissions"', false);
        $this->actingAs($member)->postJson(route('dashboard.teams.content.publish'), $payload + ['body' => 'Denied'])->assertForbidden();
        $this->actingAs($owner)->post(route('dashboard.teams.content.grant'), $payload + ['member_id' => $member->id, 'allow' => 1])->assertRedirect();
        $this->actingAs($member)->post(route('dashboard.teams.content.publish'), $payload + ['body' => '<script>Team history</script>'])->assertRedirect();
        $id = \Illuminate\Support\Facades\DB::table('team_posts')->where('team_id', $team->id)->value('id');
        $this->get(route('teams.public.show', ['publicId'=>$team->username, 'tab'=>'posts']))->assertOk()->assertSee('Team history')->assertDontSee('<script>Team history</script>', false);
        $this->postJson(route('dashboard.teams.content.remove'), $payload + ['post_id' => $id, 'acknowledge' => 1])->assertForbidden();
        $this->actingAs($owner)->post(route('dashboard.teams.content.grant'), $payload + ['member_id' => $member->id, 'allow' => 0])->assertRedirect();
        $this->actingAs($member)->postJson(route('dashboard.teams.content.publish'), $payload + ['body' => 'Denied again'])->assertForbidden();
        app(\App\Services\Team\TeamMembershipDeparture::class)->leave($member, $team);
        $this->get(route('teams.public.show', ['publicId'=>$team->username, 'tab'=>'posts']))->assertOk()->assertSee('Team history');
        $this->actingAs($owner)->post(route('dashboard.teams.content.remove'), $payload + ['post_id' => $id, 'acknowledge' => 1])->assertRedirect();
        $this->get(route('teams.public.show', ['publicId'=>$team->username, 'tab'=>'posts']))->assertOk()->assertDontSee('Team history');
        $this->assertDatabaseHas('team_posts', ['id' => $id, 'author_id' => $member->id, 'removed_by' => $owner->id]);
    }

    public function test_admin_team_review_and_lifecycle_are_super_admin_only(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $admin = User::findOrFail(Seeded::GOD_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Admin review team']);
        $team->members()->attach($owner->id, ['game_id' => $team->game_id]);
        $this->actingAs($admin)->get(route('admin.teams.index', ['q' => 'Admin review']))->assertOk()->assertSee('Admin review team');
        $candidate = User::findOrFail(Seeded::VERIFIED_ID);
        $team->members()->attach($candidate->id, ['game_id' => $team->game_id]);
        app(\App\Services\Team\TeamCaptainService::class)->replace($owner, $team, [['user_id' => $candidate->id, 'priority' => 1]]);
        \Illuminate\Support\Facades\DB::table('team_ownership_transfers')->insert([
            'team_id' => $team->id, 'owner_id' => $owner->id, 'recipient_id' => $candidate->id,
            'recipient_membership_id' => \Illuminate\Support\Facades\DB::table('team_memberships')->where('team_id', $team->id)->where('user_id', $candidate->id)->value('id'),
            'owner_phone_digest' => str_repeat('a', 64), 'recipient_phone_digest' => str_repeat('b', 64),
            'owner_code_digest' => str_repeat('c', 64), 'recipient_code_digest' => str_repeat('d', 64),
            'status' => 'pending', 'expires_at' => now()->addMinutes(5), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->get(route('admin.teams.show', $team->public_id))->assertOk()->assertSee('Admin review team')
            ->assertSee('تاریخچه کاپیتان‌ها')->assertSee('انتشار محتوا')->assertSee('تاریخچه انتقال مالکیت')
            ->assertSee($candidate->username)->assertSee('در انتظار تأیید')
            ->assertDontSee(str_repeat('a', 64))->assertDontSee(str_repeat('b', 64))
            ->assertDontSee(str_repeat('c', 64))->assertDontSee(str_repeat('d', 64));
        $this->postJson(route('admin.teams.lifecycle', $team->public_id), ['action' => 'dissolve', 'reason' => 'Denied', 'acknowledge' => 1])->assertUnprocessable();
        $this->post(route('admin.teams.lifecycle', $team->public_id), ['action' => 'suspend', 'reason' => 'Review required', 'acknowledge' => 1])->assertRedirect();
        $this->assertDatabaseHas('teams', ['id' => $team->id, 'lifecycle_status' => 'suspended']);
        $this->get(route('admin.teams.show', $team->public_id))->assertOk()->assertSee('Review required');
        $this->post(route('admin.teams.lifecycle', $team->public_id), ['action' => 'restore', 'reason' => 'Review complete', 'acknowledge' => 1])->assertRedirect();
        $this->assertDatabaseHas('teams', ['id' => $team->id, 'lifecycle_status' => 'active']);
        // The existing admin middleware redirects ordinary users home.
        $this->actingAs($owner)->get(route('admin.teams.index'))->assertRedirect(route('home'));
        $this->post(route('admin.teams.lifecycle', $team->public_id), [
            'action' => 'suspend', 'reason' => 'Unauthorized change', 'acknowledge' => 1,
        ])->assertRedirect(route('home'));
        $this->assertDatabaseHas('teams', ['id' => $team->id, 'lifecycle_status' => 'active']);
        // Staff without route permission are rejected by the existing ACL.
        $staff = User::findOrFail(Seeded::STAFF_NONE_ID);
        $this->actingAs($staff)->get(route('admin.teams.index'))->assertRedirect(route('admin.home'));
        $this->assertFalse(Gate::forUser($staff)->allows('manageSettings', Team::class));
        // Even when the outer ACL admits staff, the independent team policy denies access.
        $this->withoutMiddleware(\App\Http\Middleware\Privileges::class);
        $this->get(route('admin.teams.index'))->assertForbidden();
        $this->postJson(route('admin.teams.lifecycle', $team->public_id), [
            'action' => 'suspend', 'reason' => 'Unauthorized staff change', 'acknowledge' => 1,
        ])->assertForbidden();
        $this->assertDatabaseHas('teams', ['id' => $team->id, 'lifecycle_status' => 'active']);
        $this->assertFalse(Gate::forUser($owner)->allows('manageSettings', Team::class));
    }

    public function test_admin_settings_reject_stale_writes_and_allow_inheritance(): void
    {
        $admin = User::findOrFail(Seeded::GOD_ID);
        $service = app(\App\Services\Team\TeamSettings::class);
        $game = \App\Models\Game::findOrFail(Seeded::GAME_ID);
        $revision = $service->revision($game);
        $this->actingAs($admin)->get(route('admin.teams.settings', ['game' => $game->id]))->assertOk();
        $data = ['game_id' => $game->id, 'revision' => $revision, 'settings' => ['max_members' => 40]];
        $this->post(route('admin.teams.settings.save'), $data)->assertRedirect();
        $this->assertSame(40, $service->forGame($game)['max_members']);
        $this->get(route('admin.teams.settings', ['game' => $game->id]))->assertOk()
            ->assertSee('ارث‌بری از سراسری')->assertSee('تاریخچه تغییرات')->assertSee('بعد:')->assertSee('40');
        $data['settings']['max_members'] = 41;
        $this->postJson(route('admin.teams.settings.save'), $data)->assertUnprocessable();
        $data['revision'] = $service->revision($game);
        $data['settings']['max_members'] = null;
        $this->post(route('admin.teams.settings.save'), $data)->assertRedirect();
        $this->assertSame($service->defaults()['max_members'], $service->forGame($game)['max_members']);
    }
}

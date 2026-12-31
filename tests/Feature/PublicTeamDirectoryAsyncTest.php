<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\Seeded;
use Tests\TestCase;

class PublicTeamDirectoryAsyncTest extends TestCase
{
    use DatabaseTransactions;

    private string $originalPublic;
    private string $temporaryPublic;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalPublic = public_path();
        $this->temporaryPublic = sys_get_temp_dir().'/atorit-public-directory-'.Str::uuid();
        File::ensureDirectoryExists($this->temporaryPublic.'/build-modern');
        // 404 responses use the legacy error view, which hashes its three CSS sources.
        // Keep this fixture complete instead of masking the expected 404 as a 500.
        File::copyDirectory($this->originalPublic.'/assets/css/frontend', $this->temporaryPublic.'/assets/css/frontend');
        File::copyDirectory($this->originalPublic.'/assets/js/frontend', $this->temporaryPublic.'/assets/js/frontend');
        // Authenticated 404 pages also render legacy notification/chat assets.
        foreach (['web-push.js', 'chat-alerts.js'] as $asset) {
            File::copy($this->originalPublic.'/assets/js/'.$asset, $this->temporaryPublic.'/assets/js/'.$asset);
        }
        if (File::exists($this->originalPublic.'/mix-manifest.json')) {
            File::copy($this->originalPublic.'/mix-manifest.json', $this->temporaryPublic.'/mix-manifest.json');
        }
        app()->usePublicPath($this->temporaryPublic);
        File::put($this->temporaryPublic.'/build-modern/manifest.json', json_encode([
            'src/app.js' => ['file' => 'assets/app-test.js', 'src' => 'src/app.js', 'isEntry' => true, 'css' => ['assets/app-test.css']],
        ], JSON_THROW_ON_ERROR));
    }

    protected function tearDown(): void
    {
        app()->usePublicPath($this->originalPublic);
        File::deleteDirectory($this->temporaryPublic);
        parent::tearDown();
    }

    public function test_directory_public_identifier_and_membership_link_respect_visibility(): void
    {
        config(['teams.public_enabled'=>true,'teams.dashboard_enabled'=>true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $captain = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner,'owner')->create(['name'=>'Public identifier visible','membership_mode'=>'invite']);
        $team->members()->attach($captain->id,['game_id'=>$team->game_id,'captain_priority'=>1]);
        $hidden = Team::factory()->create(['name'=>'Public identifier hidden','lifecycle_status'=>'suspended']);
        foreach ([[], ['X-Public-Page'=>'1'], ['X-Async-Fragment'=>'1']] as $headers) {
            $this->get(route('teams.public.index',['q'=>$team->public_id]),$headers)->assertOk()
                ->assertSee($team->name)->assertSee('data-team-membership-link',false)
                ->assertSee('ui-card-stretched-link',false)
                ->assertSee(route('teams.public.show',['publicId'=>$team->username,'tab'=>'membership-terms']))
                ->assertSee('ui-team-card-people',false)->assertSee('ui-team-card-sporting',false)
                ->assertSee('data-public-sporting-facts',false)->assertSee('سقف اعضا در بازی')
                ->assertSee($owner->username)->assertSee($captain->username)->assertSee('کاپیتان اول')
                ->assertSee('فقط دعوت')->assertDontSee($hidden->name);
            $this->get(route('teams.public.index',['q'=>$hidden->public_id]),$headers)->assertOk()
                ->assertDontSee($hidden->name);
        }
        $this->get(route('teams.public.show',['publicId'=>$team->username,'tab'=>'membership-terms']))->assertOk()
            ->assertSee('عضویت در این تیم فقط با دعوت مدیر تیم امکان‌پذیر است.');
    }

    public function test_public_competition_tab_and_card_counts_exclude_private_and_canceled_registrations(): void
    {
        config(['teams.public_enabled'=>true]);
        $game = Game::findOrFail(Seeded::GAME_ID);
        $game->forceFill(['teams_enabled'=>true,'publish'=>1])->saveQuietly();
        $team = Team::factory()->for(User::findOrFail(Seeded::ORGANIZER_ID),'owner')->for($game)->create();
        foreach ([
            Seeded::COMPETITION_OPEN=>[1,3,'Public event visible'],
            Seeded::COMPETITION_PRIVATE=>[0,3,'Private event hidden'],
            Seeded::COMPETITION_DRAFT=>[1,4,'Withdrawn event hidden'],
        ] as $id=>[$public,$participantStatus,$title]) {
            $competition = \App\Models\Competition\Competition::findOrFail($id);
            $competition->forceFill(['game_id'=>$game->id,'title'=>$title,'is_team'=>1,'is_fake'=>0,'is_public'=>$public,'publish'=>1,'approval_status'=>1,'status'=>3])->saveQuietly();
            $competition->participants()->create(['participant_type'=>$team->getMorphClass(),'participant_id'=>$team->id,'status'=>$participantStatus,'quota'=>1]);
        }
        $this->get(route('teams.public.index',['q'=>$team->public_id]),['X-Async-Fragment'=>'1'])->assertOk()
            ->assertViewHas('publicFacts',fn ($facts)=>$facts[$team->id]['competitions']===1)
            ->assertDontSee('Private event hidden');
        $url = route('teams.public.show',['publicId'=>$team->username,'tab'=>'competitions']);
        foreach ([[$url,[]],[$url.'&section=competitions',['X-Async-Fragment'=>'1']],[$url.'&section=snapshot',['X-Async-Fragment'=>'1']]] as [$page,$headers]) {
            $this->get($page,$headers)->assertOk()->assertSee('Public event visible')
                ->assertSee(route('competitions.single',\App\Models\Competition\Competition::findOrFail(Seeded::COMPETITION_OPEN)->slug))
                ->assertDontSee('Private event hidden')->assertDontSee('Withdrawn event hidden');
        }
    }

    public function test_advanced_directory_filters_preserve_public_boundary(): void
    {
        config(['teams.public_enabled' => true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $game = Game::factory()->teamsEnabled()->create();
        $other = Game::factory()->teamsEnabled()->create();
        $first = Team::factory()->for($owner, 'owner')->for($game)->create(['name'=>'Advanced Filter Alpha']);
        $second = Team::factory()->for($owner, 'owner')->for($other)->create(['name'=>'Advanced Filter Beta']);
        $hidden = Team::factory()->for($owner, 'owner')->for($game)->create(['name'=>'Advanced Filter Hidden','lifecycle_status'=>'suspended']);
        $first->forceFill(['membership_mode'=>'open'])->save();
        $second->forceFill(['membership_mode'=>'approval'])->save();
        foreach ([[], ['X-Async-Fragment'=>'1']] as $headers) {
            $this->get(route('teams.public.index',['q'=>'Advanced Filter','games'=>[$game->id,$other->id],'fee'=>'free','admission'=>'open','capacity'=>'available','competition'=>'none','sort'=>'popularity']),$headers)
                ->assertOk()->assertSee($first->name)->assertDontSee($second->name)->assertDontSee($hidden->name);
            $this->get(route('teams.public.index',['q'=>'Advanced Filter','games'=>[$game->id,$other->id],'sort'=>'honors']),$headers)
                ->assertOk()->assertSee($first->name)->assertSee($second->name)->assertDontSee($hidden->name);
            foreach ([['games'=>'bad'],['games'=>['0']],['fee'=>'invalid'],['sort'=>['members']],['capacity'=>'invalid'],['competition'=>'invalid'],['admission'=>'invalid']] as $invalid) {
                $this->get(route('teams.public.index',$invalid),$headers)->assertNotFound();
            }
        }
    }

    public function test_directory_paid_filter_uses_latest_tariff_and_preserves_legacy_game(): void
    {
        config(['teams.public_enabled' => true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $game = Game::factory()->teamsEnabled()->create();
        $paid = Team::factory()->for($owner,'owner')->for($game)->create(['name'=>'Tariff Filter Paid']);
        $free = Team::factory()->for($owner,'owner')->for($game)->create(['name'=>'Tariff Filter Free']);
        foreach ([[$paid,0],[$paid,100000],[$free,100000],[$free,0]] as [$team,$amount]) {
            \Illuminate\Support\Facades\DB::table('team_setting_revisions')->insert([
                'scope'=>'teams.membership.tariff.'.$team->id,'actor_id'=>$owner->id,
                'old_values'=>json_encode(['annual_fee'=>0]),'new_values'=>json_encode(['annual_fee'=>$amount]),'created_at'=>now(),
            ]);
        }
        foreach ([[], ['X-Async-Fragment'=>'1']] as $headers) {
            $this->get(route('teams.public.index',['q'=>'Tariff Filter','game'=>$game->id,'fee'=>'paid']),$headers)
                ->assertOk()->assertSee($paid->name)->assertDontSee($free->name);
            $this->get(route('teams.public.index',['q'=>'Tariff Filter','games'=>[$game->id],'fee'=>'free']),$headers)
                ->assertOk()->assertSee($free->name)->assertDontSee($paid->name);
        }
    }

    public function test_comparison_links_to_public_rankings(): void
    {
        config(['teams.public_enabled' => true]);
        foreach ([[], ['X-Public-Page' => '1']] as $headers) {
            $this->get(route('teams.public.compare'), $headers)->assertOk()
                ->assertSee(route('teams.public.rankings'));
        }
    }

    public function test_public_navigation_returns_nonempty_page_fragments(): void
    {
        config(['teams.public_enabled' => true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Navigation Contract Team']);
        foreach ([route('teams.public.index'), route('teams.public.rankings'), route('teams.public.compare'), route('teams.public.show', $team->username)] as $url) {
            $this->get($url, ['X-Public-Page' => '1'])->assertOk()
                ->assertHeader('X-Public-Page', '1')
                ->assertSee('data-public-page', false)
                ->assertSee('<h1', false)
                ->assertDontSee('<!doctype html>', false)
                ->assertDontSee('ui-public-topbar', false);
        }
    }

    public function test_only_team_profile_opts_into_hybrid_width_on_native_and_async_navigation(): void
    {
        config(['teams.public_enabled' => true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Hybrid Width Contract']);

        foreach ([[], ['X-Public-Page' => '1']] as $headers) {
            $this->get(route('teams.public.show', $team->username), $headers)->assertOk()
                ->assertSee('data-public-width="hybrid"', false)
                ->assertSee('ui-public-contained', false)
                ->assertSee('data-hero-variant="immersive"', false)
                ->assertSee('x-ref="header"', false);
            foreach ([route('teams.public.index'), route('teams.public.rankings'), route('teams.public.compare')] as $url) {
                $this->get($url, $headers)->assertOk()->assertDontSee('data-public-width=', false);
            }
        }
        $this->get(route('teams.public.show', ['publicId' => $team->username, 'section' => 'header']), ['X-Async-Fragment' => '1'])
            ->assertOk()->assertSee('ui-team-cinematic-hero', false)->assertDontSee('data-public-width=', false);
    }

    public function test_cinematic_profile_preserves_overlay_and_actions_in_live_fragments(): void
    {
        config(['teams.public_enabled' => true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Cinematic Hero Contract']);
        $url = route('teams.public.show', $team->username);

        foreach ([[$url, []], [$url.'?section=header', ['X-Async-Fragment' => '1']], [$url.'?section=snapshot', ['X-Async-Fragment' => '1']]] as [$page, $headers]) {
            $response = $this->get($page, $headers)->assertOk()
                ->assertSee('data-hero-summary="overlay"', false)
                ->assertSee('ui-team-cinematic-hero', false)
                ->assertSee('data-hero-variant="immersive"', false)
                ->assertSee('ui-profile-scoreboard', false)
                ->assertSee('data-follow-presentation="heart"', false)
                ->assertSee('data-share-url="'.route('teams.public.show', $team->public_id).'"', false);
            $this->assertMatchesRegularExpression('/class="ui-kit-hero-stage"[^>]*>.*class="ui-profile-summary"/s', $response->getContent());
        }
    }

    public function test_profile_cover_prefers_team_then_game_then_abstract_in_full_and_live_views(): void
    {
        config(['teams.public_enabled' => true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $game = Game::factory()->teamsEnabled()->create([
            'gamePictures' => [['original' => 'games/photos/profile-game-cover.jpg']],
        ]);
        $team = Team::factory()->for($owner, 'owner')->for($game)->create([
            'cover_path' => 'teams/covers/profile-custom-cover.jpg',
        ]);
        $url = route('teams.public.show', $team->username);
        $gameCover = getImage($game->gamePictures, 0);

        foreach ([
            [$url, []],
            [$url, ['X-Public-Page' => '1']],
            [$url.'?section=header', ['X-Async-Fragment' => '1']],
            [$url.'?section=snapshot&tab=overview', ['X-Async-Fragment' => '1']],
        ] as [$page, $headers]) {
            $team->forceFill(['cover_path' => 'teams/covers/profile-custom-cover.jpg'])->save();
            $game->forceFill(['gamePictures' => [['original' => 'games/photos/profile-game-cover.jpg']]])->save();
            $this->get($page, $headers)->assertOk()
                ->assertSee('data-hero-art="image"', false)
                ->assertSee('src="'.e($team->coverUrl()).'"', false)
                ->assertDontSee('src="'.e($gameCover).'"', false);

            $team->forceFill(['cover_path' => null])->save();
            $this->get($page, $headers)->assertOk()
                ->assertSee('data-hero-art="image"', false)
                ->assertSee('src="'.e($gameCover).'"', false)
                ->assertDontSee('profile-custom-cover.jpg', false);

            foreach ([[], [['original' => '']]] as $pictures) {
                $game->forceFill(['gamePictures' => $pictures])->save();
                $this->get($page, $headers)->assertOk()
                    ->assertSee('data-hero-art="abstract"', false)
                    ->assertDontSee('profile-game-cover.jpg', false);
            }
        }
    }

    public function test_directory_card_uses_custom_cover_then_game_artwork_then_placeholder(): void
    {
        config(['teams.public_enabled' => true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $game = Game::factory()->teamsEnabled()->create([
            'gamePictures' => [['original' => 'games/photos/directory-fallback-cover.jpg']],
        ]);
        $team = Team::factory()->for($owner, 'owner')->for($game)->create([
            'name' => 'Directory Artwork Contract',
            'cover_path' => 'teams/covers/directory-custom-cover.jpg',
        ]);
        $url = route('teams.public.index', ['q' => $team->name]);
        $gameCover = $game->coverUrl();

        foreach ([[], ['X-Public-Page' => '1'], ['X-Async-Fragment' => '1']] as $headers) {
            $team->forceFill(['cover_path' => 'teams/covers/directory-custom-cover.jpg'])->save();
            $game->forceFill(['gamePictures' => [['original' => 'games/photos/directory-fallback-cover.jpg']]])->save();
            $this->get($url, $headers)->assertOk()
                ->assertSee('src="'.e($team->coverUrl()).'"', false)
                ->assertDontSee('src="'.e($gameCover).'"', false);

            $team->forceFill(['cover_path' => null])->save();
            $this->get($url, $headers)->assertOk()
                ->assertSee('src="'.e($gameCover).'"', false)
                ->assertDontSee('directory-custom-cover.jpg', false);

            foreach ([[], [['original' => '']]] as $pictures) {
                $game->forceFill(['gamePictures' => $pictures])->save();
                $this->get($url, $headers)->assertOk()
                    ->assertSee('data-atorit-icon="shield"', false)
                    ->assertDontSee('directory-fallback-cover.jpg', false);
            }
        }
        $this->assertNull($team->fresh()->coverUrl());
    }

    public function test_account_sidebar_is_private_and_outside_replaceable_public_content(): void
    {
        config(['teams.public_enabled' => true, 'teams.dashboard_enabled' => true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $viewer = User::findOrFail(Seeded::GOD_ID);
        $viewer->wallet = 87654321;
        $viewer->saveQuietly();
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Private Sidebar Contract']);
        $url = route('teams.public.show', $team->username);

        $this->get($url)->assertOk()
            ->assertDontSee('data-public-account-sidebar', false)
            ->assertDontSee('87,654,321')
            ->assertDontSee('data-wallet-link=', false);
        $this->actingAs($viewer)->get($url)->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('data-public-account-sidebar', false)
            ->assertSee('id="public-account-drawer"', false)
            ->assertSee('87,654,321')
            ->assertSee('href="'.route('dashboard.wallet').'" data-public-native data-wallet-link="cash"', false)
            ->assertSee('href="'.route('dashboard.WalletTransactions', ['gift' => 1]).'" data-public-native data-wallet-link="gift"', false)
            ->assertSee('data-pro-active="true"', false)
            ->assertSee('ارتقا حساب کاربری به آتوریت پرو')
            ->assertSee('دسترسی کامل به امکانات ویژه و رقابت در سطح بالاتر.')
            ->assertSee('ارتقا به پرو')
            ->assertSee('data-atorit-icon="rocket"', false)
            ->assertSee('href="'.route('dashboard.pro').'"', false);
        $this->actingAs(User::findOrFail(Seeded::MEMBER_ID))->get($url)->assertOk()
            ->assertSee('data-pro-active="false"', false)
            ->assertSee('ارتقا حساب کاربری به آتوریت پرو')
            ->assertSee('ارتقا به پرو')
            ->assertDontSee('مدیریت اشتراک');
        $this->actingAs($viewer);
        $directory = $this->get(route('teams.public.index'))->assertOk()
            ->assertSee('data-public-backdrop="arena"', false);
        // Verify the exact shared foreground structure that the browser
        // regression exercises, rather than only testing the presence of classes.
        $document = new \DOMDocument();
        @$document->loadHTML('<?xml encoding="UTF-8">'.$directory->getContent());
        $xpath = new \DOMXPath($document);
        $shell = '//div[contains(concat(" ",normalize-space(@class)," ")," ui-public-shell ")]';
        $layout = $shell.'/div[contains(concat(" ",normalize-space(@class)," ")," ui-public-account-layout ")]';
        $this->assertSame(1,$xpath->query($layout.'/aside[@data-public-account-sidebar]')->length);
        $this->assertSame(1,$xpath->query($layout.'/main[@id="public-content"]')->length);
        $this->assertSame(1,$xpath->query($shell.'/div[contains(concat(" ",normalize-space(@class)," ")," ui-public-backdrop ")]')->length);
        $this->get($url, ['X-Public-Page' => '1'])->assertOk()
            ->assertDontSee('data-public-account-sidebar', false)
            ->assertDontSee('87,654,321')
            ->assertDontSee('id="public-account-drawer"', false)
            ->assertDontSee('data-wallet-link=', false);
    }

    public function test_directory_full_page_and_fragment_contracts_are_distinct(): void
    {
        config(['teams.public_enabled' => true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Directory Contract Team']);
        $url = route('teams.public.index');

        $full = $this->get($url)->assertOk()
            ->assertHeaderMissing('X-Async-Fragment')
            ->assertSee('<!doctype html>', false)
            ->assertSee('<title>آتوریت - تیم‌های آتوریت</title>', false)
            ->assertSee('href="'.asset('assets/admin/img/brand/favicon.ico').'"', false)
            ->assertSee('ui-public-team-directory', false)
            ->assertSee('x-data="teamDirectory"', false)
            ->assertSee('data-directory-url="'.$url.'"', false)
            ->assertSee('method="GET"', false)
            ->assertSee('name="q"', false)
            ->assertSee('name="games[]"', false)
            ->assertSee('name="fee"', false)
            ->assertSee('name="admission"', false)
            ->assertSee('name="capacity"', false)
            ->assertSee('name="competition"', false)
            ->assertSee('name="sort"', false)
            ->assertSee('ui-glass-filter-bar', false)
            ->assertSee('ui-public-header', false)
            ->assertSee('ui-public-footer', false)
            ->assertSee($team->name);
        $this->assertStringContainsString('private', (string) $full->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', (string) $full->headers->get('Cache-Control'));

        $this->get($url, ['X-Public-Page' => '1'])->assertOk()
            ->assertSee('data-title="آتوریت - تیم‌های آتوریت"', false);

        $fragment = $this->get($url, ['X-Async-Fragment' => '1'])->assertOk()
            ->assertHeader('X-Async-Fragment', '1')
            ->assertSee($team->name)
            ->assertSee('ui-discovery-result-count', false)
            ->assertSee('ui-public-team-card', false)
            ->assertSee('ui-public-team-name', false)
            ->assertSee('ui-discovery-card-footer', false)
            ->assertSee($team->username);
        $this->assertMatchesRegularExpression('/^text\/html\b/i', (string) $fragment->headers->get('Content-Type'));
        $this->assertStringContainsString('private', (string) $fragment->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', (string) $fragment->headers->get('Cache-Control'));

        $body = strtolower($fragment->getContent());
        $this->assertStringNotContainsString('<!doctype', $body);
        $this->assertStringNotContainsString('<html', $body);
        $this->assertStringNotContainsString('ui-public-header', $body);
        $this->assertStringNotContainsString('ui-public-footer', $body);
        $this->assertStringNotContainsString('ui-public-team-directory', $body);
        $this->assertStringNotContainsString('ui-public-filters', $body);
        $this->assertStringNotContainsString('ui-glass-filter-bar', $body);
        $this->assertStringNotContainsString('<form', $body);
        $this->assertStringNotContainsString('ui-page-header', $body);

        $notOptedIn = $this->get($url, ['X-Async-Fragment' => 'true'])->assertOk()
            ->assertHeaderMissing('X-Async-Fragment')
            ->assertSee('ui-public-header', false)
            ->assertSee('<!doctype html>', false);
        $this->assertStringContainsString('Directory Contract Team', $notOptedIn->getContent());
    }

    public function test_fragment_uses_the_same_filters_visibility_and_pagination_as_the_full_page(): void
    {
        config(['teams.public_enabled' => true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $game = Game::factory()->teamsEnabled()->create(['name' => 'Directory Async Game']);
        $otherGame = Game::factory()->teamsEnabled()->create(['name' => 'Other Async Game']);
        $other = Team::factory()->for($owner, 'owner')->create([
            'game_id' => $otherGame->id,
            'name' => 'Sorted Team Other Game',
        ]);
        $hidden = Team::factory()->for($owner, 'owner')->create([
            'game_id' => $game->id,
            'name' => 'Sorted Team Hidden',
            'lifecycle_status' => 'suspended',
        ]);
        foreach (range(1, 25) as $index) {
            Team::factory()->for($owner, 'owner')->create([
                'game_id' => $game->id,
                'name' => sprintf('Sorted Team %02d', $index),
            ]);
        }

        $url = route('teams.public.index', [
            'q' => 'Sorted',
            'game' => (string) $game->id,
            'page' => 2,
        ]);
        $fragment = $this->get($url, ['X-Async-Fragment' => '1'])->assertOk()
            ->assertHeader('X-Async-Fragment', '1')
            ->assertSee('Sorted Team 25')
            ->assertDontSee('Sorted Team 01')
            ->assertDontSee('Sorted Team Other Game')
            ->assertDontSee('Sorted Team Hidden')
            ->assertSee('25 تیم')
            ->assertSee('ui-pagination', false)
            ->assertSee('page=1', false);
        $this->assertSame(1, substr_count($fragment->getContent(), 'ui-public-team-card'));

        $full = $this->get($url)->assertOk()
            ->assertHeaderMissing('X-Async-Fragment')
            ->assertSee('Sorted Team 25')
            ->assertDontSee('Sorted Team 01')
            ->assertDontSee('Sorted Team Other Game')
            ->assertDontSee('Sorted Team Hidden');
        $this->assertStringContainsString('page=1', $full->getContent());

        $this->get(route('teams.public.index', [
            'q' => 'Sorted',
            'game' => (string) $game->id,
            'page' => 'not-a-page',
        ]), ['X-Async-Fragment' => '1'])->assertOk()
            ->assertSee('Sorted Team 01')
            ->assertDontSee('Sorted Team 25');

        $invalidFilters = [
            ['q' => ['bad']],
            ['q' => str_repeat('a', 101)],
            ['game' => '0'],
            ['game' => ['1']],
            ['game' => 'invalid'],
        ];
        foreach ($invalidFilters as $filters) {
            $this->get(route('teams.public.index', $filters))->assertNotFound();
            $this->get(route('teams.public.index', $filters), ['X-Async-Fragment' => '1'])->assertNotFound();
        }
    }

    public function test_directory_cards_show_public_cover_and_fallback_without_private_data(): void
    {
        config(['teams.public_enabled' => true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $covered = Team::factory()->for($owner, 'owner')->create([
            'name'=>'Directory Media Covered',
            'avatar_path'=>'teams/avatars/directory-logo.png',
            'cover_path'=>'teams/covers/directory-cover.png',
        ]);
        $fallback = Team::factory()->for($owner, 'owner')->create(['name'=>'Directory Media Fallback']);
        $hidden = Team::factory()->for($owner, 'owner')->create([
            'name'=>'Directory Media Hidden','lifecycle_status'=>'suspended',
            'cover_path'=>'teams/covers/hidden-cover.png',
        ]);
        $url = route('teams.public.index', ['q'=>'Directory Media']);
        foreach ([[], ['X-Async-Fragment'=>'1']] as $headers) {
            $response = $this->get($url, $headers)->assertOk()
                ->assertHeader('Vary','X-Async-Fragment, X-Public-Page')
                ->assertSee($covered->name)->assertSee($fallback->name)
                ->assertSee('teams/covers/directory-cover.png', false)
                ->assertSee('teams/avatars/directory-logo.png', false)
                ->assertSee('data-cover-ratio="wide"', false)
                ->assertSee('loading="lazy"', false)
                ->assertSee(route('teams.public.show', $covered->username), false)
                ->assertDontSee($hidden->name)->assertDontSee('hidden-cover.png', false);
            $this->assertSame(2, substr_count($response->getContent(), 'ui-public-team-card'));
        }
    }

    public function test_public_tariff_and_conditions_are_projected_in_full_and_live_views(): void
    {
        config(['teams.public_enabled'=>true, 'teams.dashboard_enabled'=>true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $game = Game::factory()->teamsEnabled()->create();
        $game->forceFill(['team_membership_conditions'=>json_encode(['min_age'=>18])])->save();
        $team = Team::factory()->for($owner, 'owner')->create(['game_id'=>$game->id, 'name'=>'Public Terms Paid']);
        $team->forceFill(['membership_conditions'=>json_encode(['max_age'=>35,'min_rank'=>10])])->save();
        $free = Team::factory()->for($owner, 'owner')->create(['game_id'=>$game->id,'name'=>'Public Terms Free']);
        $tariff = app(\App\Services\Team\Finance\TeamMembershipTariff::class);
        $first = $tariff->configure($owner, $team, 100000, 0);
        $tariff->configure($owner, $team, 250000, $first['revision_id']);
        $directory = route('teams.public.index', ['q'=>'Public Terms']);
        foreach ([[], ['X-Async-Fragment'=>'1']] as $headers) {
            $this->get($directory, $headers)->assertOk()->assertSee($free->name)
                ->assertSee('عضویت رایگان')->assertSee('250,000')->assertDontSee('100,000');
        }
        $profile = route('teams.public.show', $team->username);
        foreach (['?tab=membership-terms', '?section=membership-terms', '?section=snapshot'] as $suffix) {
            $this->get($profile.$suffix, $suffix === '?tab=membership-terms' ? [] : ['X-Async-Fragment'=>'1'])->assertOk()
                ->assertSee('250,000')->assertSee('شرایط بازی')->assertSee('شرایط اختصاصی تیم')
                ->assertSee('18 سال')->assertSee('35 سال')->assertSee('حداقل رتبه')
                ->assertDontSee('annual_fee')->assertDontSee('revision_id')
                ->assertDontSee((string) $owner->phone);
        }
        $this->get($profile.'?section=posts', ['X-Async-Fragment'=>'1'])->assertOk()
            ->assertDontSee('id="membership-terms"', false);
        $team->forceFill(['lifecycle_status'=>'suspended'])->save();
        $this->get($profile)->assertNotFound();
    }

    public function test_fragment_never_exposes_private_fields_and_keeps_output_escaped(): void
    {
        config(['teams.public_enabled' => true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create([
            'name' => 'Escaped Directory Team',
            'tagline' => '<script>window.fragmentInjected = true</script>',
        ]);
        $team->members()->attach($member->id, ['game_id' => $team->game_id]);

        $url = route('teams.public.index', ['q' => 'Escaped']);
        $fragment = $this->get($url, ['X-Async-Fragment' => '1'])->assertOk()
            ->assertHeader('X-Async-Fragment', '1')
            ->assertSee('Escaped Directory Team')
            ->assertDontSee('<script>window.fragmentInjected = true</script>', false)
            ->assertSee('&lt;script&gt;window.fragmentInjected = true&lt;/script&gt;', false);
        $this->assertStringNotContainsString('<script', $fragment->getContent());
        foreach (array_filter([(string) $owner->phone, (string) $member->phone]) as $private) {
            $this->assertStringNotContainsString($private, $fragment->getContent());
        }

        $this->get(route('teams.public.index', ['q' => '<img src=x onerror=alert(1)>']), [
            'X-Async-Fragment' => '1',
        ])->assertOk()
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertDontSee('onerror=alert(1)', false)
            ->assertSee('ui-empty', false);
    }
    public function test_public_profile_supports_scoped_posts_and_members_fragments(): void
    {
        config(['teams.public_enabled' => true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Async profile team']);
        $team->members()->attach($member->id, ['game_id' => $team->game_id]);
        $url = route('teams.public.show', $team->username);

        $profile = $this->get($url)->assertOk()->assertSee('x-data="teamProfile"', false)
            ->assertSee('data-dynamic-tab="members"', false)
            ->assertSee('data-dynamic-tab="posts"', false)
            ->assertSee('ui-public-profile-hero', false)
            ->assertSee('ui-public-profile-overview', false)
            ->assertSee('ui-public-profile-toolbar', false)
            ->assertSee('ui-public-profile-membership', false)
            ->assertDontSee('ui-journal', false)
            ->assertSee('اعضای قابل نمایش')
            ->assertSee('معرفی تیم')
            ->assertSee($team->username);
        $this->assertSame(1, preg_match_all('/<h1(?:\\s|>)/i', $profile->getContent()));
        $this->get($url.'?section=header', ['X-Async-Fragment' => '1'])
            ->assertOk()->assertHeader('X-Async-Fragment', '1')
            ->assertSee('<h1 class="ui-profile-title"><bdi>Async profile team</bdi></h1>', false)
            ->assertSee('ui-public-profile-hero', false)
            ->assertDontSee('ui-public-profile-toolbar', false);
        foreach (['posts' => 'محتوای تیم', 'members' => 'اعضای فعلی'] as $section => $label) {
            $response = $this->get($url.'?section='.$section, ['X-Async-Fragment' => '1'])
                ->assertOk()->assertHeader('X-Async-Fragment', '1')
                ->assertSee($label)->assertHeader('Cache-Control', 'no-store, private');
            $this->assertStringNotContainsString('ui-public-header', $response->getContent());
            $this->assertStringNotContainsString('team_membership_requests', $response->getContent());
            $this->assertStringNotContainsString((string) $member->phone, $response->getContent());
        }
        $this->get($url.'?section=members', ['X-Async-Fragment' => 'true'])
            ->assertOk()->assertHeaderMissing('X-Async-Fragment')->assertSee('ui-public-profile-hero', false);
        $this->get($url.'?section=invalid', ['X-Async-Fragment' => '1'])->assertNotFound();

        $team->forceFill(['lifecycle_status' => 'suspended'])->save();
        $this->get($url.'?section=members', ['X-Async-Fragment' => '1'])->assertNotFound();
    }

    public function test_member_rows_project_only_public_identity_and_same_game_score_in_all_render_modes(): void
    {
        config(['teams.public_enabled' => true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $team->members()->attach($member->id, ['game_id' => $team->game_id, 'captain_priority' => 1]);
        $member->forceFill(['displayName' => '<Member & Player>', 'profile_visibility' => 0])->saveQuietly();
        $member->meta()->create(['key' => 'Game_Rank_'.$team->game_id, 'value' => '1234']);
        $member->meta()->create(['key' => 'Game_Rank_'.$team->game_id, 'value' => '2480']);
        $member->meta()->create(['key' => 'Game_Rank_99999999', 'value' => '987654321']);
        $member->meta()->create(['key' => 'private_member_fixture', 'value' => 'NOT_PUBLIC_MEMBER_DATA']);
        $media = \App\Models\Media::create([
            'user_id' => $member->id, 'name' => 'member fixture', 'type' => 'jpg',
            'path' => ['original' => 'users/member-fixture.jpg', 'small' => 'users/member-small.jpg'],
        ]);
        $member->meta()->create(['key' => 'avatar', 'value' => $media->id]);
        $url = route('teams.public.show', $team->username);
        foreach ([
            [$url.'?tab=members', []],
            [$url.'?tab=members', ['X-Public-Page' => '1']],
            [$url.'?section=members', ['X-Async-Fragment' => '1']],
            [$url.'?section=snapshot&tab=members', ['X-Async-Fragment' => '1']],
        ] as [$page, $headers]) {
            $this->get($page, $headers)->assertOk()
                ->assertSee('ui-player-row', false)
                ->assertSee('&lt;Member &amp; Player&gt;', false)
                ->assertSee('2,480')
                ->assertSee('uploads/users/member-small.jpg', false)
                ->assertSee('کاپیتان 1')
                ->assertSee('href="'.route('dashboard.user.profile', $member->username).'"', false)
                ->assertDontSee('<Member & Player>', false)
                ->assertDontSee('987,654,321')
                ->assertDontSee('NOT_PUBLIC_MEMBER_DATA');
        }

        $member->forceFill(['profile_visibility' => User::PRIVATE_PROFILE])->saveQuietly();
        $this->get($url.'?section=members', ['X-Async-Fragment' => '1'])->assertOk()
            ->assertSee($member->username)
            ->assertSee('assets/img/default.jpg', false)
            ->assertDontSee('2,480')
            ->assertDontSee('uploads/users/member-small.jpg', false)
            ->assertDontSee('&lt;Member &amp; Player&gt;', false);
        $member->forceFill(['inactive' => 1])->saveQuietly();
        $this->get($url.'?section=members', ['X-Async-Fragment' => '1'])->assertOk()
            ->assertDontSee($member->username);
    }

    public function test_member_projection_queries_are_bounded_and_blocked_profiles_are_not_enriched(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $member->meta()->create(['key' => 'Game_Rank_'.$team->game_id, 'value' => '321']);
        $service = app(\App\Services\Team\PublicMemberPresentation::class);
        $row = (object) [
            'user_id' => $member->id, 'username' => $member->username,
            'displayName' => 'Public member example', 'profile_visibility' => 0, 'captain_priority' => null,
        ];

        $connection = \Illuminate\Support\Facades\DB::connection();
        $connection->enableQueryLog();
        try {
            $counts = [];
            foreach ([1, 30] as $size) {
                $connection->flushQueryLog();
                $page = new \Illuminate\Pagination\LengthAwarePaginator(array_fill(0, $size, $row), 31, 30, 2, ['pageName' => 'members_page']);
                $result = $service->enrich($page, $team, null);
                $this->assertSame(31, $result->total());
                $this->assertSame(2, $result->currentPage());
                $this->assertSame('members_page', $result->getPageName());
                $this->assertSame(321.0, $result->items()[0]->score);
                $counts[] = count($connection->getQueryLog());
            }
            $this->assertSame($counts[0], $counts[1]);
            $this->assertLessThanOrEqual(2, $counts[1]);
        } finally {
            $connection->disableQueryLog();
            $connection->flushQueryLog();
        }

        \Illuminate\Support\Facades\DB::table('blocks')->insertOrIgnore([
            'blocker_id' => $member->id, 'blocked_id' => $owner->id,
        ]);
        $page = new \Illuminate\Pagination\LengthAwarePaginator([$row], 1, 30);
        $restricted = $service->enrich($page, $team, $owner)->items()[0];
        $this->assertNull($restricted->profile_url);
        $this->assertNull($restricted->score);
        $this->assertSame($member->username, $restricted->name);
    }

    public function test_member_social_actions_use_existing_user_follow_and_chat_contracts(): void
    {
        config(['teams.public_enabled' => true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $viewer = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $team->members()->attach($member->id, ['game_id' => $team->game_id]);
        $member->forceFill(['profile_visibility' => User::PRIVATE_PROFILE])->saveQuietly();
        $url = route('teams.public.show', $team->username);
        $headers = ['X-Async-Fragment' => '1'];
        $this->get($url.'?section=members', $headers)->assertOk()
            ->assertSee('data-player-follow-login', false)
            ->assertDontSee('data-player-follow-id="'.$member->id.'"', false)
            ->assertDontSee('chat_id=User_'.$member->id, false);

        $this->postJson(route('api.toggleFollow'), ['type'=>'User','id'=>$member->id,'desired_user_follow'=>true])->assertUnauthorized();
        $spam = $this->mock(\App\Services\AntiSpamService::class);
        $spam->shouldReceive('check')->with('follows', \Mockery::any())->andReturn(['ok'=>true]);
        $spam->shouldReceive('check')->with('follows', \Mockery::any(), 'User|'.$member->id.'|toggle')->andReturn(['ok'=>true]);
        \Illuminate\Support\Facades\Notification::fake();
        $member->likes()->where('user_id', $viewer->id)->whereIn('action', ['follow', 'follow_request'])->delete();
        $this->actingAs($viewer)->get($url.'?section=members', $headers)->assertOk()
            ->assertSee('data-player-follow-id="'.$member->id.'" data-player-follow-state="idle"', false)
            ->assertSee('chat_id=User_'.$member->id, false);
        $payload = ['type' => 'User', 'id' => $member->id, 'desired_user_follow' => true];
        $this->postJson(route('api.toggleFollow'), array_replace($payload,['desired_user_follow'=>'invalid']))->assertUnprocessable();
        // The earlier public API /{slug} GET route shadows this legacy web route.
        // Preserve that routing contract; neither GET nor PUT may mutate explicit intent.
        $this->getJson(route('api.toggleFollow', $payload))->assertNotFound();
        $this->putJson(route('api.toggleFollow'), $payload)->assertStatus(405);
        $this->assertFalse($member->likes()->where('user_id', $viewer->id)
            ->whereIn('action', ['follow', 'follow_request'])->exists());
        $this->postJson(route('api.toggleFollow'), $payload)->assertOk()->assertJson(['ok'=>true,'status'=>'requested']);
        $this->postJson(route('api.toggleFollow'), $payload)->assertOk()->assertJson(['ok'=>true,'status'=>'requested']);
        $this->assertSame(1, $member->likes()->where('user_id',$viewer->id)->where('action','follow_request')->count());
        $this->get($url.'?section=members', $headers)->assertOk()
            ->assertSee('data-player-follow-id="'.$member->id.'" data-player-follow-state="requested"', false);
        $this->postJson(route('api.toggleFollow'), array_replace($payload,['desired_user_follow'=>false]))->assertOk()->assertJson(['ok'=>true,'status'=>'unrequested']);

        $member->forceFill(['profile_visibility'=>0])->saveQuietly();
        $this->postJson(route('api.toggleFollow'), $payload)->assertOk()->assertJson(['ok'=>true,'status'=>'followed']);
        $this->get($url.'?section=members', $headers)->assertOk()
            ->assertSee('data-player-follow-id="'.$member->id.'" data-player-follow-state="following"', false);
        $this->postJson(route('api.toggleFollow'), array_replace($payload,['desired_user_follow'=>false]))->assertOk()->assertJson(['ok'=>true,'status'=>'unfollow']);
        $this->postJson(route('api.toggleFollow'), array_replace($payload,['desired_user_follow'=>false]))->assertOk()->assertJson(['ok'=>true,'status'=>'unfollow']);
        $this->assertFalse($member->likes()->where('user_id',$viewer->id)->where('action','follow')->exists());
        // Existing callers without the opt-in flag retain the original toggle contract.
        $this->postJson(route('api.toggleFollow'), ['type'=>'User','id'=>$member->id])->assertOk()->assertJson(['ok'=>true,'status'=>'followed']);
        $this->postJson(route('api.toggleFollow'), ['type'=>'User','id'=>$member->id])->assertOk()->assertJson(['ok'=>true,'status'=>'unfollow']);

        \Illuminate\Support\Facades\DB::table('blocks')->insertOrIgnore(['blocker_id'=>$member->id,'blocked_id'=>$viewer->id]);
        $this->get($url.'?section=members', $headers)->assertOk()
            ->assertDontSee('data-player-follow-id="'.$member->id.'"', false)
            ->assertDontSee('chat_id=User_'.$member->id, false);
        $this->postJson(route('api.toggleFollow'), $payload)->assertOk()->assertJson(['ok'=>false]);

        $this->actingAs($member)->postJson(route('api.toggleFollow'), $payload)->assertOk()->assertJson(['ok'=>false]);
        $this->get($url.'?section=members', $headers)->assertOk()
            ->assertDontSee('data-player-follow-id="'.$member->id.'"', false)
            ->assertDontSee('chat_id=User_'.$member->id, false);
    }

    public function test_each_tab_has_a_native_url_and_an_independent_public_fragment(): void
    {
        config(['teams.public_enabled' => true]);
        $team = Team::factory()->for(User::findOrFail(Seeded::ORGANIZER_ID), 'owner')->create();
        $url = route('teams.public.show', $team->username);
        $labels = ['overview'=>'معرفی تیم', 'membership-terms'=>'تعرفه و شرایط عضویت', 'members'=>'اعضای فعلی', 'posts'=>'محتوای تیم', 'honors'=>'مدال‌ها و افتخارات عمومی', 'history'=>'نتایج رسمی عمومی','competitions'=>'مسابقات عمومی تیم'];
        foreach ($labels as $tab => $label) {
            $this->get($url.'?tab='.$tab)->assertOk()
                ->assertSee('data-active-tab="'.$tab.'"', false)
                ->assertSee('data-team-tab-content="'.$tab.'"', false)->assertSee($label);
            $fragment = $this->get($url.'?tab='.$tab.'&section='.$tab, ['X-Async-Fragment'=>'1'])
                ->assertOk()->assertHeader('X-Async-Fragment','1')->assertSee($label)
                ->assertDontSee('data-dynamic-tabs',false)->assertDontSee('data-public-account-sidebar',false);
            foreach ($labels as $other => $otherLabel) {
                if ($other !== $tab) $fragment->assertDontSee($otherLabel);
            }
            $snapshot = $this->get($url.'?tab='.$tab.'&section=snapshot', ['X-Async-Fragment'=>'1'])
                ->assertOk()->assertSee('data-profile-fragment="header"',false)->assertSee('data-profile-fragment="'.$tab.'"',false);
            foreach (array_keys($labels) as $other) {
                if ($other !== $tab) $snapshot->assertDontSee('data-profile-fragment="'.$other.'"',false);
            }
        }
        $this->get($url.'?tab=invalid')->assertNotFound();
        $this->get($url.'?tab[]=members')->assertNotFound();
    }

    public function test_smart_membership_action_respects_mode_price_and_viewer(): void
    {
        config(['teams.public_enabled'=>true, 'teams.dashboard_enabled'=>true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $viewer = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['membership_mode'=>'open']);
        $url = route('teams.public.show', $team->username);
        $dialog = 'id="join-team-'.$team->public_id.'"';
        $this->get($url)->assertOk()->assertSee('ورود برای عضویت')->assertDontSee($dialog,false);
        $this->actingAs($viewer)->get($url)->assertOk()->assertSee($dialog,false)
            ->assertSee('name="confirm_membership"',false)->assertSee('name="from_public" value="1"',false);
        $team->forceFill(['membership_mode'=>'invite'])->save();
        $this->get($url)->assertOk()->assertSee('فقط با دعوت')->assertDontSee($dialog,false);
        $team->forceFill(['membership_mode'=>'approval'])->save();
        app(\App\Services\Team\Finance\TeamMembershipTariff::class)->configure($owner,$team,100000,0);
        $this->get($url)->assertOk()->assertSee($dialog,false)->assertSee('ارسال درخواست عضویت')
            ->assertSee('در این مرحله وجهی دریافت نمی‌شود');
        $team->forceFill(['membership_mode'=>'open'])->save();
        $this->get($url)->assertOk()->assertSee('id="paid-join-'.$team->public_id.'"', false)->assertDontSee($dialog,false);
        $this->actingAs($owner)->get($url)->assertOk()->assertSee('ورود به پنل تیم')->assertDontSee($dialog,false);
    }

    public function test_profile_share_uses_stable_public_id_not_current_query_or_viewer(): void
    {
        config(['teams.public_enabled'=>true, 'teams.dashboard_enabled'=>true]);
        $team = Team::factory()->for(User::findOrFail(Seeded::ORGANIZER_ID),'owner')->create(['name'=>'Share Contract Team']);
        $url = route('teams.public.show',$team->username);
        $stable = route('teams.public.show',$team->public_id);
        $this->get($stable)->assertRedirect($url);
        foreach ([[$url.'?private_marker=not-shared',[]],[$url.'?section=header&private_marker=not-shared',['X-Async-Fragment'=>'1']],[$url.'?section=snapshot',['X-Async-Fragment'=>'1']]] as [$page,$headers]) {
            $this->get($page,$headers)->assertOk()
                ->assertSee('data-share-url="'.$stable.'"',false)
                ->assertSee('data-share-title="Share Contract Team"',false)
                ->assertDontSee('data-share-url="'.$stable.'?',false);
        }
        $this->actingAs(User::findOrFail(Seeded::MEMBER_ID))->get($url)->assertOk()
            ->assertSee('data-share-url="'.$stable.'"',false);
        $team->forceFill(['lifecycle_status'=>'suspended'])->save();
        $this->get($stable)->assertNotFound();
    }

    public function test_follow_state_is_consistent_across_public_cards_and_profile_fragments(): void
    {
        config(['teams.public_enabled'=>true, 'teams.dashboard_enabled'=>true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $viewer = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name'=>'Follow Directory Contract']);
        $team->likes()->create(['action'=>\App\Models\Like::FOLLOW,'user_id'=>$viewer->id]);
        $directory = route('teams.public.index',['q'=>$team->name]);
        $profile = route('teams.public.show',$team->username);
        $endpoint = route('teams.public.follow',$team->public_id,false);
        $fragment = ['X-Async-Fragment'=>'1'];
        foreach ([[$directory,[]],[$directory,$fragment],[$profile,[]],[$profile.'?section=header',$fragment],[$profile.'?section=snapshot',$fragment]] as [$url,$headers]) {
            $this->get($url,$headers)->assertOk()
                ->assertSee('data-follow-count="1"',false)
                ->assertSee('data-follow-initial="0"',false)
                ->assertSee('ورود برای دنبال کردن')
                ->assertDontSee('data-follow-endpoint="'.$endpoint.'"',false);
        }
        $this->actingAs($viewer);
        foreach ([[$directory,[]],[$directory,$fragment],[$profile,[]],[$profile.'?section=header',$fragment],[$profile.'?section=snapshot',$fragment]] as [$url,$headers]) {
            $response = $this->get($url,$headers)->assertOk()
                ->assertSee('data-follow-count="1"',false)
                ->assertSee('data-follow-initial="1"',false)
                ->assertSee('data-follow-endpoint="'.$endpoint.'"',false);
            $this->assertStringContainsString('no-store',(string) $response->headers->get('Cache-Control'));
        }
        $this->actingAs($owner)->get($directory,$fragment)->assertOk()
            ->assertSee('data-follow-initial="0"',false)->assertSee('data-follow-count="1"',false);
        foreach (['posts','members'] as $section) {
            $this->get($profile.'?section='.$section,$fragment)->assertOk()->assertDontSee('data-follow-control',false);
        }
        $team->forceFill(['lifecycle_status'=>'suspended'])->save();
        $this->get($directory,$fragment)->assertOk()->assertDontSee($team->name)->assertDontSee($endpoint,false);
    }

    public function test_realtime_snapshot_and_header_use_public_visibility_and_visitor_state(): void
    {
        config(['teams.public_enabled' => true, 'teams.dashboard_enabled' => true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create(['name' => 'Realtime public team']);
        $team->members()->attach($member->id, ['game_id' => $team->game_id]);
        $url = route('teams.public.show', $team->username);
        $headers = ['X-Async-Fragment' => '1'];

        $this->get(route('teams.public.index'))->assertOk()->assertDontSee('data-public-team-id', false);
        $this->get($url)->assertOk()->assertSee('data-public-team-id="'.$team->public_id.'"', false)
            ->assertDontSee('data-user-id=', false);
        $this->get($url.'?section=snapshot', $headers)->assertOk()
            ->assertHeader('X-Async-Fragment', '1')->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('data-profile-fragment="header"', false)
            ->assertSee('data-profile-fragment="posts"', false)
            ->assertSee('data-profile-fragment="members"', false)
            ->assertDontSee('ورود به پنل تیم')
            ->assertDontSee((string) $member->phone);
        $this->actingAs($member)->get($url.'?section=header', $headers)->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('ورود به پنل تیم')
            ->assertDontSee('data-profile-fragment="posts"', false)
            ->assertDontSee((string) $member->phone);

        $team->forceFill(['lifecycle_status' => 'suspended'])->save();
        $this->get($url.'?section=snapshot', $headers)->assertNotFound();
        $this->get($url.'?section=header', $headers)->assertNotFound();
    }
}

<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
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
            ->assertOk()->assertSee('Owned unique')->assertSee('Joined unique')->assertDontSee('Foreign unique');
        $this->get(route('dashboard.teams.index', ['team' => $joined->public_id]))
            ->assertOk()->assertSee('نقش شما: عضو')->assertSee($user->username);
        $this->get(route('dashboard.teams.index', ['team' => $owned->public_id]))
            ->assertOk()->assertSee('نقش شما: مالک');
        $this->get(route('dashboard.teams.index', ['team' => $foreign->public_id]))->assertNotFound();
        $this->assertFalse(Gate::forUser($user)->allows('update', $joined));
        $joined->members()->detach($user->id);
        $this->get(route('dashboard.teams.index', ['team' => $joined->public_id]))->assertNotFound();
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

    public function test_realtime_settings_do_not_expose_server_secret(): void
    {
        config(['broadcasting.default' => 'pusher', 'broadcasting.connections.pusher.key' => 'public-test-key',
            'broadcasting.connections.pusher.secret' => 'private-secret-not-for-browser']);
        $this->actingAs(User::findOrFail(Seeded::MEMBER_ID))->get(route('dashboard.teams.index'))
            ->assertOk()->assertSee('data-team-live', false)->assertSee('public-test-key')
            ->assertDontSee('private-secret-not-for-browser');
    }
}

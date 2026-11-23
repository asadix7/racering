<?php

namespace Tests\Feature;

use App\Enums\CompetitionStatus;
use App\Models\Competition\Competition;
use App\Models\CompetitionAdmin;
use App\Models\Enums\CompetitionApprovalStatus;
use App\Models\Game;
use App\Models\User;
use App\Notifications\competition\CompetitionAdminInvitedNotification;
use App\Notifications\competition\CompetitionAdminRespondedNotification;
use App\Services\Competition\CompetitionApprovalService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Competition admins: the organizer invites up to 3 admins with chosen permissions; each permission
 * unlocks only its own manage actions. Runs against the configured database inside a rolled-back transaction.
 */
class CompetitionAdminTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;
    private Competition $competition;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        $this->owner       = $this->makeUser();
        $this->makePro($this->owner);
        $this->competition = $this->makeCompetition($this->owner);
    }

    // ── access gate ─────────────────────────────────────────────

    public function test_a_stranger_cannot_run_any_manage_action()
    {
        $stranger = $this->makeUser();

        foreach (['start', 'cancel', 'invite', 'cancel-invite', 'restrict', 'upload-media', 'set-time', 'invite-admin', 'update-settings', 'unknown-action'] as $action) {
            $this->action($stranger, ['action' => $action])
                ->assertJson(['ok' => false, 'msg' => 'شما به این بخش دسترسی ندارید']);
        }
    }

    // ── inviting ────────────────────────────────────────────────

    public function test_owner_invites_an_admin_and_the_user_is_notified()
    {
        $user = $this->makeUser();

        $this->invite($user, ['set_time', 'gallery'])->assertJson(['ok' => true]);

        $row = $this->adminRow($user);
        $this->assertSame(CompetitionAdmin::STATUS_PENDING, $row->status);
        $this->assertSame(['set_time', 'gallery'], $row->permissions);
        $this->assertSame($this->owner->id, (int) $row->inviter_id);
        Notification::assertSentTo($user, CompetitionAdminInvitedNotification::class);
    }

    public function test_full_access_is_stored_alone()
    {
        $user = $this->makeUser();

        $this->invite($user, ['ban', 'full', 'gallery'])->assertJson(['ok' => true]);

        $this->assertSame(['full'], $this->adminRow($user)->permissions);
    }

    public function test_invite_validation()
    {
        $user = $this->makeUser();

        $this->invite($user, [])->assertJson(['ok' => false, 'msg' => 'حداقل یک دسترسی انتخاب کنید']);
        $this->invite($user, ['hack'])->assertJson(['ok' => false, 'msg' => 'دسترسی انتخاب شده نامعتبر است']);
        $this->invite($this->owner, ['full'])->assertJson(['ok' => false, 'msg' => 'برگزار کننده مسابقه نمی‌تواند ادمین باشد']);
        $this->action($this->owner, ['action' => 'invite-admin', 'invite_to' => 'nobody' . Str::random(8), 'permissions' => ['ban']])
            ->assertJson(['ok' => false, 'msg' => 'کاربر مورد نظر یافت نشد']);

        $this->invite($user, ['ban'])->assertJson(['ok' => true]);
        $this->invite($user, ['ban'])->assertJson(['ok' => false, 'msg' => 'دعوتنامه ادمین قبلا برای این کاربر ارسال شده است']);
    }

    public function test_at_most_three_admins_and_cancelling_frees_a_slot()
    {
        [$a, $b, $c, $d] = [$this->makeUser(), $this->makeUser(), $this->makeUser(), $this->makeUser()];

        $this->invite($a, ['ban'])->assertJson(['ok' => true]);
        $this->invite($b, ['ban'])->assertJson(['ok' => true]);
        $this->invite($c, ['ban'])->assertJson(['ok' => true]);
        $this->invite($d, ['ban'])->assertJson(['ok' => false]);

        $this->action($this->owner, ['action' => 'cancel-admin-invite', 'id' => $this->adminRow($a)->id])->assertJson(['ok' => true]);
        $this->assertSame(CompetitionAdmin::STATUS_CANCELED, $this->adminRow($a)->status);

        $this->invite($d, ['ban'])->assertJson(['ok' => true]);
    }

    public function test_a_cancelled_invite_can_be_sent_again()
    {
        $user = $this->makeUser();
        $this->invite($user, ['ban']);
        $this->action($this->owner, ['action' => 'cancel-admin-invite', 'id' => $this->adminRow($user)->id]);

        $this->invite($user, ['gallery'])->assertJson(['ok' => true]);

        $this->assertSame(CompetitionAdmin::STATUS_PENDING, $this->adminRow($user)->status);
        $this->assertSame(['gallery'], $this->adminRow($user)->permissions);
        Notification::assertSentToTimes($user, CompetitionAdminInvitedNotification::class, 2);
    }

    // ── responding ──────────────────────────────────────────────

    public function test_a_pending_admin_has_no_access_until_accepting()
    {
        $user = $this->makeUser();
        $this->invite($user, ['gallery']);

        $this->action($user, ['action' => 'remove-media', 'id' => 0])->assertJson(['msg' => 'شما به این بخش دسترسی ندارید']);

        $this->respond($user, $this->adminRow($user)->id, true)
            ->assertJson(['ok' => true, 'status' => 'قبول شده']);

        $this->assertSame(CompetitionAdmin::STATUS_ACCEPTED, $this->adminRow($user)->status);
        Notification::assertSentTo($this->owner, CompetitionAdminRespondedNotification::class);
        $this->actingAs($user);
        $this->assertTrue($this->freshCompetition()->canManage('gallery'));
    }

    public function test_reject_and_responding_twice()
    {
        $user = $this->makeUser();
        $this->invite($user, ['gallery']);
        $id = $this->adminRow($user)->id;

        $this->respond($user, $id, false)->assertJson(['ok' => true, 'status' => 'رد شده']);
        $this->respond($user, $id, true)->assertJson(['ok' => false]);
        $this->assertSame(CompetitionAdmin::STATUS_REJECTED, $this->adminRow($user)->status);
    }

    public function test_only_the_invited_user_can_respond()
    {
        $user = $this->makeUser();
        $this->invite($user, ['gallery']);

        $this->respond($this->makeUser(), $this->adminRow($user)->id, true)
            ->assertJson(['ok' => false, 'msg' => 'دعوتنامه ای یافت نشد']);
        $this->assertSame(CompetitionAdmin::STATUS_PENDING, $this->adminRow($user)->status);
    }

    // ── permissions ─────────────────────────────────────────────

    public function test_an_admin_only_gets_the_permissions_they_were_given()
    {
        $admin = $this->acceptedAdmin(['set_time', 'gallery']);

        $this->actingAs($admin);
        $competition = $this->freshCompetition();
        $this->assertTrue($competition->caneEdit());
        $this->assertTrue($competition->canManage('set_time'));
        $this->assertFalse($competition->canManage('cancel'));
        $this->assertFalse($competition->canCancelAction());
        $this->assertFalse($competition->canManageAdmins());

        foreach (['start', 'new-step', 'shuffle', 'makeGroups', 'drawLeague', 'cancel', 'restrict', 'invite', 'invite-admin', 'update-settings'] as $action) {
            $this->action($admin, ['action' => $action])->assertJson(['msg' => 'شما به این بخش دسترسی ندارید']);
        }
    }

    public function test_draw_controls_require_the_draw_permission()
    {
        $withoutDraw = $this->acceptedAdmin(['start_end']);

        $this->actingAs($withoutDraw)->get(route('dashboard.competitions.edit', $this->competition->id))
            ->assertOk()
            ->assertDontSee('data-action="shuffle"', false)
            ->assertDontSee('data-action="drawLeague"', false)
            ->assertDontSee('data-action="makeGroups"', false);

        $withDraw = $this->acceptedAdmin(['draw']);
        $this->actingAs($withDraw);
        $this->assertTrue($this->freshCompetition()->canManage('draw'));
    }

    public function test_the_manage_page_opens_for_admins_but_not_strangers()
    {
        // gallery only: no settings tab at all, no admin management
        $this->actingAs($this->acceptedAdmin(['gallery']))->get(route('dashboard.competitions.edit', $this->competition->id))
            ->assertOk()
            ->assertSee('id="mgt-pane-gallery"', false)
            ->assertDontSee('id="mgt-pane-settings"', false)
            ->assertDontSee('id="add-admin"', false)
            ->assertDontSee('data-action="start"', false);

        // description: the reduced settings form instead of the full one
        $this->actingAs($this->acceptedAdmin(['description']))->get(route('dashboard.competitions.edit', $this->competition->id))
            ->assertOk()
            ->assertSee('update-settings-limited', false)
            ->assertDontSee('action=update-settings"', false)
            ->assertDontSee('id="mgt-pane-gallery"', false);

        $this->actingAs($this->makeUser())->get(route('dashboard.competitions.edit', $this->competition->id))
            ->assertNotFound();
    }

    public function test_owner_sees_admin_section_and_modal()
    {
        $this->acceptedAdmin(['gallery']);

        $this->actingAs($this->owner)->get(route('dashboard.competitions.edit', $this->competition->id))
            ->assertOk()
            ->assertSee('mgt-admins', false)
            ->assertSee('data-mgt-admin-open', false)
            ->assertSee('id="add-admin"', false)
            ->assertSee('گالری مسابقات');
    }

    public function test_non_pro_owner_sees_the_locked_feature_but_cannot_invite_an_admin()
    {
        $this->owner->meta()->where('key', 'isPro')->delete();
        $this->owner->forceFill(['is_VIP' => 0])->saveQuietly();
        $invited = $this->makeUser();

        $this->actingAs($this->owner)->get(route('dashboard.competitions.edit', $this->competition->id))
            ->assertOk()
            ->assertSee('mgt-admins--locked', false)
            ->assertSee('ویژه کاربران پرو')
            ->assertSee(route('dashboard.pro'), false)
            ->assertDontSee('id="add-admin"', false);

        $this->invite($invited, ['gallery'])
            ->assertJson(['ok' => false, 'msg' => 'مدیریت ادمین‌ها ویژه کاربران پرو است']);
        $this->assertDatabaseMissing('competition_admins', [
            'competition_id' => $this->competition->id,
            'user_id' => $invited->id,
        ]);
    }

    public function test_owner_can_add_an_admin_after_the_competition_has_ended()
    {
        $this->competition->forceFill(['status' => CompetitionStatus::FINISHED])->saveQuietly();
        $invited = $this->makeUser();

        $this->actingAs($this->owner)->get(route('dashboard.competitions.edit', $this->competition->id))
            ->assertOk()
            ->assertSee('data-mgt-admin-open', false);

        $this->invite($invited, ['gallery'])->assertJson(['ok' => true]);
        $admin = $this->adminRow($invited);

        $this->respond($invited, $admin->id, true)
            ->assertJson(['ok' => true]);
        $this->assertSame(CompetitionAdmin::STATUS_ACCEPTED, $admin->fresh()->status);
    }

    public function test_a_full_access_admin_manages_other_admins_but_not_themselves()
    {
        $full  = $this->acceptedAdmin(['full']);
        $other = $this->acceptedAdmin(['ban']);
        $mine  = $this->adminRow($full);

        $this->action($full, ['action' => 'update-admin', 'id' => $this->adminRow($other)->id, 'permissions' => ['gallery']])
            ->assertJson(['ok' => true]);
        $this->assertSame(['gallery'], $this->adminRow($other)->permissions);

        $this->action($full, ['action' => 'update-admin', 'id' => $mine->id, 'permissions' => ['ban']])
            ->assertJson(['ok' => false, 'msg' => 'امکان تغییر دسترسی خودتان وجود ندارد']);
        $this->action($full, ['action' => 'remove-admin', 'id' => $mine->id])
            ->assertJson(['ok' => false, 'msg' => 'امکان حذف خودتان وجود ندارد']);

        $this->action($full, ['action' => 'remove-admin', 'id' => $this->adminRow($other)->id])->assertJson(['ok' => true]);
        $this->assertSame(CompetitionAdmin::STATUS_CANCELED, $this->adminRow($other)->status);
    }

    public function test_competitions_list_includes_competitions_the_user_administers()
    {
        $admin = $this->acceptedAdmin(['gallery']);

        $response = $this->actingAs($admin)->getJson(route('dashboard.competitions.ajax'))->assertOk();

        $row = collect($response->json('competitions'))->firstWhere('id', $this->competition->id);
        $this->assertNotNull($row);
        $this->assertTrue($row['isAdmin']);
    }

    // ── limited settings ────────────────────────────────────────

    public function test_limited_settings_only_change_permitted_fields()
    {
        $admin = $this->acceptedAdmin(['description']);
        $capacity = $this->competition->capacity;

        $this->action($admin, [
            'action'      => 'update-settings-limited',
            'title'       => 'عنوان ادمین',
            'description' => '<p>توضیح جدید</p>',
            'rules'       => '',
            'capacity'    => 999,
            'start_at'    => now()->addDays(5)->timestamp,
        ])->assertRedirect();

        $competition = $this->freshCompetition();
        $this->assertSame('عنوان ادمین', $competition->title);
        $this->assertSame('<p>توضیح جدید</p>', $competition->content);
        $this->assertEquals($capacity, $competition->capacity);
    }

    public function test_limited_settings_without_a_matching_permission_are_rejected()
    {
        $admin = $this->acceptedAdmin(['gallery']);
        $title = $this->competition->title;

        $this->action($admin, ['action' => 'update-settings-limited', 'title' => 'HACK'])
            ->assertRedirect()
            ->assertSessionHasErrors();

        $this->assertSame($title, $this->freshCompetition()->title);
    }

    public function test_limited_settings_on_a_visible_competition_wait_for_site_approval()
    {
        $this->competition->forceFill(['approval_status' => CompetitionApprovalStatus::APPROVED])->save();
        $admin = $this->acceptedAdmin(['description']);
        $title = $this->competition->title;

        $this->action($admin, ['action' => 'update-settings-limited', 'title' => 'منتظر تایید', 'description' => '<p>x</p>'])
            ->assertRedirect();

        $competition = $this->freshCompetition();
        $this->assertSame($title, $competition->title);
        $payload = $competition->pendingRevision()->first()->payload;
        $this->assertSame(1, $payload['_limited']);
        $this->assertSame('منتظر تایید', $payload['title']);

        $siteAdmin = $this->makeUser(['type' => 1]);
        $this->actingAs($siteAdmin);
        app(CompetitionApprovalService::class)->approve($competition, $siteAdmin);

        $this->assertSame('منتظر تایید', $this->freshCompetition()->title);
    }

    // ── helpers ─────────────────────────────────────────────────

    private function makeUser(array $attributes = []): User
    {
        return User::forceCreate($attributes + [
            'username'    => 'adm' . Str::lower(Str::random(10)),
            'displayName' => 'کاربر تست',
            'email'       => Str::random(12) . '@example.test',
            'password'    => bcrypt(Str::random(16)),
            'socials'     => '[]',
            'code_melli'  => '',
            'cart_number' => '',
            'inactive'    => 0,
            'is_VIP'      => 0,
            'type'        => 2,
        ])->fresh(); // load the columns that only have database defaults (the dashboard layout reads them)
    }

    private function makeCompetition(User $owner): Competition
    {
        return Competition::forceCreate([
            'user_id'         => $owner->id,
            'game_id'         => Game::query()->value('id'),
            'title'           => 'مسابقه تست ادمین',
            'slug'            => 'admin-test-' . Str::lower(Str::random(8)),
            'type'            => 1,
            'publish'         => 1,
            'is_online'       => 1,
            'is_public'       => 1,
            'is_team'         => 0,
            'want_send_sms'   => 0,
            'status'          => CompetitionStatus::SIGNING_UP,
            'capacity'        => 8,
            'approval_status' => CompetitionApprovalStatus::PENDING,
            'start_at'        => now()->addDays(3),
        ]);
    }

    private function makePro(User $user): void
    {
        $user->meta()->create([
            'key' => 'isPro',
            'value' => json_encode(['isPro' => true, 'expired_at' => now()->addYear()->toDateTimeString()]),
        ]);
        $user->forceFill(['is_VIP' => 1])->saveQuietly();
    }

    private function action(User $as, array $data)
    {
        return $this->actingAs($as)->postJson(route('dashboard.competitions.action', $this->competition->id), $data);
    }

    private function invite(User $user, array $permissions)
    {
        return $this->action($this->owner, ['action' => 'invite-admin', 'invite_to' => $user->username, 'permissions' => $permissions]);
    }

    private function respond(User $as, $id, bool $confirm)
    {
        return $this->actingAs($as)->postJson(route('dashboard.notifications.adminInviteResponse'), ['id' => $id, 'confirm' => $confirm]);
    }

    private function acceptedAdmin(array $permissions): User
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

    private function adminRow(User $user): CompetitionAdmin
    {
        return $this->competition->competitionAdmins()->where('user_id', $user->id)->firstOrFail();
    }

    private function freshCompetition(): Competition
    {
        return Competition::findOrFail($this->competition->id);
    }
}

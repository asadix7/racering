<?php

namespace Tests\Feature;

use App\Models\Like;
use App\Models\Team;
use App\Models\User;
use App\Services\AntiSpamService;
use App\Services\Team\TeamFollowService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamFollowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_explicit_follow_is_idempotent_and_independent_of_membership(): void
    {
        config(['teams.public_enabled' => true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $actor = User::findOrFail(Seeded::MEMBER_ID);
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $url = route('teams.public.follow', $team->public_id);
        $this->mock(AntiSpamService::class)->shouldReceive('check')->with('follows', \Mockery::any())->andReturn(['ok'=>true]);
        $this->postJson($url, ['following'=>true])->assertUnauthorized();
        $before = DB::table('team_memberships')->where('team_id', $team->id)->count();
        $this->actingAs($actor)->postJson($url, ['following'=>true])->assertOk()->assertExactJson(['following'=>true,'count'=>1]);
        $this->postJson($url, ['following'=>true])->assertOk()->assertExactJson(['following'=>true,'count'=>1]);
        $this->assertSame(1, $team->likes()->where('action', Like::FOLLOW)->count());
        $this->assertSame($before, DB::table('team_memberships')->where('team_id', $team->id)->count());
        $this->assertSame($team->id, $team->likes()->firstOrFail()->likeable->id);
        $service = app(TeamFollowService::class);
        $this->assertSame(['following'=>false,'count'=>1], $service->states([$team])[$team->id]);
        $this->assertSame(['following'=>true,'count'=>1], $service->states([$team],$actor)[$team->id]);
        $this->assertSame(['following'=>false,'count'=>1], $service->states([$team],$other)[$team->id]);
        $this->assertTrue($service->followedTeams($actor)->whereKey($team->id)->exists());
        $this->assertFalse($service->followedTeams($other)->whereKey($team->id)->exists());
        $this->postJson($url, ['following'=>false])->assertOk()->assertExactJson(['following'=>false,'count'=>0]);
        $this->postJson($url, ['following'=>false])->assertOk()->assertExactJson(['following'=>false,'count'=>0]);
        $this->assertSame(0, $team->likes()->where('action', Like::FOLLOW)->count());
    }

    public function test_visibility_validation_and_account_access_are_enforced(): void
    {
        config(['teams.public_enabled' => true]);
        $actor = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for(User::findOrFail(Seeded::ORGANIZER_ID), 'owner')->create();
        $url = route('teams.public.follow', $team->public_id);
        $this->mock(AntiSpamService::class)->shouldReceive('check')->with('follows', \Mockery::any())->andReturn(['ok'=>true]);
        $this->actingAs($actor)->postJson($url, ['following'=>'invalid'])->assertUnprocessable();
        $this->postJson($url, ['following'=>true])->assertOk();
        $team->forceFill(['lifecycle_status'=>'suspended'])->save();
        $this->postJson($url, ['following'=>true])->assertNotFound();
        $this->assertSame(['following'=>false,'count'=>0], app(TeamFollowService::class)->states([$team],$actor)[$team->id]);
        $this->assertFalse(app(TeamFollowService::class)->followedTeams($actor)->whereKey($team->id)->exists());
        $team->forceFill(['lifecycle_status'=>'active'])->save();
        $team->game()->update(['teams_enabled'=>false]);
        $this->postJson($url, ['following'=>true])->assertNotFound();
        $team->game()->update(['teams_enabled'=>true]);
        $actor->forceFill(['inactive'=>1])->saveQuietly();
        $this->actingAs($actor)->postJson($url, ['following'=>true])->assertForbidden();
        config(['teams.public_enabled'=>false]);
        $this->postJson($url, ['following'=>true])->assertNotFound();
        $this->assertSame(1, $team->likes()->where('action',Like::FOLLOW)->count());
    }
}

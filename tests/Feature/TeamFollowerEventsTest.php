<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Models\Like;
use App\Notifications\Team\TeamFollowerNotice;
use App\Services\Team\TeamFollowerEvents;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamFollowerEventsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_post_delivery_is_private_to_current_followers_and_retry_safe(): void
    {
        config(['teams.public_enabled'=>true]);
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $viewer = User::findOrFail(Seeded::MEMBER_ID);
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($owner,'owner')->create(['name'=>'<img src=x onerror=alert(1)>']);
        $team->likes()->create(['action'=>Like::FOLLOW,'user_id'=>$viewer->id]);
        $team->likes()->create(['action'=>Like::FOLLOW,'user_id'=>$owner->id]);
        $team->likes()->create(['action'=>Like::FOLLOW,'user_id'=>$other->id,'created_at'=>now()->addDay()]);
        $post = DB::table('team_posts')->insertGetId(['team_id'=>$team->id,'author_id'=>$owner->id,'body'=>'Public content','created_at'=>now(),'updated_at'=>now()]);
        $events = app(TeamFollowerEvents::class);
        $at = now()->toDateTimeString();
        $events->deliver('post',(string) $post,$owner->id,$at);
        $events->deliver('post',(string) $post,$owner->id,$at);
        $query = $viewer->notifications()->where('type',TeamFollowerNotice::class);
        $this->assertSame(1,(clone $query)->count());
        $data = $query->firstOrFail()->data;
        $this->assertStringNotContainsString('<img',$data['text']);
        $this->assertSame(route('teams.public.show',$team->public_id,false).'#posts',$data['url']);
        $this->assertSame(0,$owner->notifications()->where('type',TeamFollowerNotice::class)->count());
        $this->assertSame(0,$other->notifications()->where('type',TeamFollowerNotice::class)->count());
        $team->likes()->where('user_id',$viewer->id)->delete();
        $second = DB::table('team_posts')->insertGetId(['team_id'=>$team->id,'author_id'=>$owner->id,'body'=>'Another post','created_at'=>now(),'updated_at'=>now()]);
        $events->deliver('post',(string) $second,$owner->id,$at);
        $this->assertSame(1,$viewer->notifications()->where('type',TeamFollowerNotice::class)->count());
        $team->likes()->create(['action'=>Like::FOLLOW,'user_id'=>$viewer->id]);
        DB::table('team_posts')->where('id',$second)->update(['removed_at'=>now()]);
        $events->deliver('post',(string) $second,$owner->id,$at);
        $this->assertSame(1,$viewer->notifications()->where('type',TeamFollowerNotice::class)->count());
        $this->assertContains(TeamFollowerNotice::class,config('app.dashboard.notificationTypes'));
    }
}

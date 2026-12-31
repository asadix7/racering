<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\Game;
use App\Models\User;
use App\Models\Competition\Competition;
use App\Services\Competition\PublicTeamSportingRead;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\Seeded;
use Tests\TestCase;

final class PublicTeamSportingReadTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_standings_exclude_private_results_and_hidden_teams(): void
    {
        config(['teams.public_enabled'=>true]);
        $game = Game::findOrFail(Seeded::GAME_ID);
        $game->forceFill(['teams_enabled'=>true,'publish'=>1])->saveQuietly();
        $actor = User::findOrFail(Seeded::ORGANIZER_ID);
        $home = Team::factory()->for($actor,'owner')->for($game)->create();
        $away = Team::factory()->for(User::findOrFail(Seeded::VERIFIED_ID),'owner')->for($game)->create();
        foreach ([Seeded::COMPETITION_OPEN=>1,Seeded::COMPETITION_PRIVATE=>0] as $id=>$public) {
            Competition::findOrFail($id)->forceFill(['game_id'=>$game->id,'is_team'=>1,'is_fake'=>0,'is_public'=>$public,'publish'=>1,'approval_status'=>1,'status'=>4])->saveQuietly();
            DB::table('team_sporting_results')->insert(['competition_id'=>$id,'game_id'=>$game->id,'match_kind'=>'league','match_id'=>'read-test-'.$id,
                'host_team_id'=>$home->id,'guest_team_id'=>$away->id,'actor_id'=>$actor->id,'host_score'=>2,'guest_score'=>1,
                'host_players'=>'[]','guest_players'=>'[]','created_at'=>now()]);
        }
        $read = app(PublicTeamSportingRead::class);
        $this->assertSame(['played'=>1,'wins'=>1,'draws'=>0,'losses'=>0,'points'=>3],$read->summary($home));
        $this->assertSame(1,$read->history($home)->total());
        $this->assertSame([3],array_column($read->trend($home),'value'));
        $this->assertSame([0],array_column($read->trend($away),'value'));
        $this->assertSame(2,$read->leaderboard((int) $game->id)->total());
        foreach ([Seeded::COMPETITION_OPEN,Seeded::COMPETITION_PRIVATE] as $id) {
            DB::table('team_sporting_honors')->insert(['competition_id'=>$id,'team_id'=>$home->id,'subject_kind'=>'team','subject_id'=>$home->id,'placement'=>1,'medal'=>'gold','created_at'=>now()]);
        }
        foreach ([Seeded::COMPETITION_OPEN,Seeded::COMPETITION_PRIVATE] as $id) {
            Competition::findOrFail($id)->participants()->create(['participant_type'=>$home->getMorphClass(),'participant_id'=>$home->id,'status'=>3,'quota'=>1]);
        }
        $this->assertSame(1,$read->competitions($home)->total());
        $this->assertSame(['competitions'=>1,'honors'=>1],$read->directoryFacts([$home])[$home->id]);
        $this->assertSame([],$read->directoryFacts([]));
        $this->assertSame(Seeded::COMPETITION_OPEN,(int)$read->competitions($home)->items()[0]->id);
        $this->assertSame(1,(int) $read->honors($home)['counts']['gold']);
        $this->assertSame(1,$read->honors($home)['history']->total());
        $comparison = $read->compare($home,$away);
        $this->assertSame(1,$comparison['played']);
        $this->assertSame(1,$comparison['firstWins']);
        $this->assertSame(0,$comparison['secondWins']);
        $this->assertSame(1,$comparison['matches']->total());
        $away->forceFill(['lifecycle_status'=>'suspended'])->saveQuietly();
        $this->assertSame(1,$read->leaderboard((int) $game->id)->total());
        $this->assertNull($read->history($home)->items()[0]->guest_name);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);
        $read->compare($home,$away);
    }
}

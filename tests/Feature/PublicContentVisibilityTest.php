<?php

namespace Tests\Feature;

use App\Enums\CompetitionStatus;
use App\Http\Controllers\Frontend\BlogController;
use App\Http\Controllers\Frontend\SearchController;
use App\Models\BlogPost;
use App\Models\Competition\Competition;
use App\Models\Game;
use App\Models\Enums\CompetitionApprovalStatus;
use App\Models\Tweet;
use App\Models\User;
use App\Services\CompetitionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PublicContentVisibilityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_test_upload_route_is_removed(): void
    {
        $this->assertFalse(Route::has('api.upload'));
    }

    public function test_pending_wall_posts_and_private_walls_require_access(): void
    {
        $viewer = $this->user('viewer');
        $author = $this->user('author');
        $wall = $this->user('wall', User::PRIVATE_PROFILE);

        $post = Tweet::withoutEvents(fn () => Tweet::create([
            'from_id' => $author->id,
            'to_id' => $wall->id,
            'type' => 'text',
            'content' => ['text' => 'Fixture text'],
            'publish' => 0,
        ]));

        $this->assertFalse(Tweet::visibleOnWallTo($viewer)->whereKey($post)->exists());
        $this->assertTrue(Tweet::visibleOnWallTo($wall)->whereKey($post)->exists());

        Tweet::withoutEvents(fn () => $post->update(['publish' => 1]));
        $this->assertFalse(Tweet::visibleOnWallTo($viewer)->whereKey($post)->exists());

        $wall->likes()->create(['user_id' => $viewer->id, 'action' => 'follow']);
        $this->assertTrue(Tweet::visibleOnWallTo($viewer)->whereKey($post)->exists());
    }

    public function test_private_competition_hides_details_and_iframe_from_uninvited_visitor(): void
    {
        $owner = $this->user('owner');
        $visitor = $this->user('visitor');
        $competition = Competition::withoutEvents(fn () => Competition::create([
            'user_id' => $owner->id,
            'game_id' => Game::query()->value('id'),
            'title' => 'Private fixture',
            'slug' => 'private-fixture',
            'type' => 1,
            'publish' => 1,
            'is_public' => 0,
            'is_online' => 0,
            'is_team' => 0,
            'want_send_sms' => 0,
            'approval_status' => CompetitionApprovalStatus::APPROVED,
            'status' => CompetitionStatus::SIGNING_UP,
            'capacity' => 8,
            'entry_price' => 0,
        ]));

        $this->get(route('competitions.single.iframe', ['id' => $competition->id]))->assertNotFound();
        $this->actingAs($visitor);
        $this->assertFalse($competition->canViewPrivateCompetition($visitor));

        $competition->inviteAction($visitor, $owner);
        $this->assertSame(
            $competition->id,
            app(CompetitionService::class)->getCompetition(['id' => $competition->id])->id
        );
    }

    public function test_unpublished_blog_posts_are_hidden_from_search_and_slider(): void
    {
        $owner = $this->user('blog-owner');
        foreach (['draft' => 0, 'published' => 1] as $slug => $published) {
            BlogPost::withoutEvents(fn () => BlogPost::forceCreate([
                'user_id' => $owner->id,
                'title' => "BlogVisibilityFixture {$slug}",
                'slug' => $slug . '-visibility-fixture',
                'publish' => $published,
                'active_slider' => 1,
            ]));
        }

        $request = Request::create('/search');
        $view = app(SearchController::class)->index($request, 'BlogVisibilityFixture');
        $this->assertSame(['published-visibility-fixture'], $view->getData()['posts']->pluck('slug')->all());

        config(['app.theme.blog.selectedCategories' => [], 'app.theme.blog.showPostsFrom' => []]);
        $view = app(BlogController::class)->index(Request::create('/blog', 'GET', ['s' => 'BlogVisibilityFixture']));
        $urls = collect($view->getData()['blogSliders'])->pluck('url')->filter()->implode(' ');
        $this->assertStringContainsString('published-visibility-fixture', $urls);
        $this->assertStringNotContainsString('draft-visibility-fixture', $urls);
    }

    private function user(string $username, int $visibility = 0): User
    {
        return User::withoutEvents(fn () => User::create([
            'username' => 'visibility-test-' . $username,
            'type' => 2,
            'profile_visibility' => $visibility,
            'password' => 'synthetic-hash',
        ]));
    }
}

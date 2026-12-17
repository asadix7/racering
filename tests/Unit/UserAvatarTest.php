<?php

namespace Tests\\Unit;

use App\\Models\\User;
use Mockery;
use Tests\\TestCase;

class UserAvatarTest extends TestCase
{
    public function test_default_avatar_uses_the_static_public_asset_without_a_resize_query(): void
    {
        $meta = Mockery::mock();
        $meta->shouldReceive('with')->once()->with('media')->andReturnSelf();
        $meta->shouldReceive('latest')->once()->andReturnSelf();
        $meta->shouldReceive('firstWhere')->once()->with(['key' => 'avatar'])->andReturn(null);

        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('meta')->once()->andReturn($meta);

        $this->assertSame(asset('/assets/img/default.jpg'), $user->avatar());
    }

    public function test_configured_favicon_exists_and_matches_the_web_manifest(): void
    {
        $favicon = config('app.favicon');

        $this->assertFileExists(public_path(ltrim($favicon, '/')));

        $manifest = json_decode(
            file_get_contents(public_path('manifest.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $this->assertSame($favicon, $manifest['icons'][0]['src']);
    }
}

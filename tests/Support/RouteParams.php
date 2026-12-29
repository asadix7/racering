<?php

namespace Tests\Support;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;

/** Route names for snapshots and feature-map.php, and seeded values for route parameters. */
final class RouteParams
{
    /** Fixture ids that only exist while a route-matrix cell runs. */
    private const REPORT_ID = 1;
    private const COMPLAINT_ID = 1;
    private const TAG_SLUG = 'test-tag';

    public static function key(Route $route): string
    {
        return implode('|', array_diff($route->methods(), ['HEAD'])) . ' /' . ltrim($route->uri(), '/');
    }

    /** Rows some pages need and the baseline seeder does not create. Call inside a transaction. */
    public static function createFixtures(): void
    {
        $at = ['created_at' => '2026-01-01 12:00:00', 'updated_at' => '2026-01-01 12:00:00'];

        DB::table('user_reports')->insert($at + [
            'id' => self::REPORT_ID, 'reporter_id' => Seeded::MEMBER_ID,
            'reported_user_id' => Seeded::VERIFIED_ID, 'message' => 'گزارش آزمایشی',
        ]);
        DB::table('complaints')->insert($at + [
            'id' => self::COMPLAINT_ID, 'user_id' => Seeded::MEMBER_ID, 'competitor_user_id' => Seeded::VERIFIED_ID,
            'competition_id' => Seeded::COMPETITION_ELIMINATION, 'ticket_id' => Seeded::TICKET_ID, 'status' => '0',
            'matchable_type' => 'Match', 'matchable_id' => Seeded::MATCH_ELIMINATION_UUID,
        ]);
        DB::table('tags')->insert($at + ['id' => 1, 'name' => 'برچسب آزمایشی', 'slug' => self::TAG_SLUG]);

        // The app stores tie-break rules when it creates a league or group tournament; its manage page needs them.
        foreach ([Seeded::COMPETITION_LEAGUE, Seeded::COMPETITION_GROUP] as $competitionId) {
            DB::table('meta')->insert($at + [
                'metable_type' => 'Competitions', 'metable_id' => $competitionId, 'key' => 'winnerRules',
                'value' => json_encode(['goal_difference' => 1, 'face_to_face_game' => 0]),
            ]);
        }
    }

    /**
     * Concrete URLs for a route URI. Most routes have one; tournament pages have one per state.
     *
     * @return array<string,string>|null variant label ('' for the main one) => path; null when a parameter is unmapped
     */
    public static function paths(string $uri): ?array
    {
        $uri = '/' . ltrim($uri, '/');
        if (!str_contains($uri, '{')) {
            return ['' => $uri];
        }

        $open = Seeded::COMPETITION_OPEN;
        $blog = Seeded::BLOG_PUBLISHED_SLUG;

        if ($uri === '/t/{slug}') {
            return self::perTournament(fn (int $id, string $slug) => "/t/{$slug}");
        }
        if ($uri === '/t/AT{id}/iframe') {
            return self::perTournament(fn (int $id) => "/t/AT{$id}/iframe");
        }
        if ($uri === '/dashboard/tournaments/AT{id}') {
            return self::perTournament(fn (int $id) => "/dashboard/tournaments/AT{$id}");
        }
        if ($uri === '/dashboard/tournaments/create/{type}') {
            return ['' => '/dashboard/tournaments/create/elimination', 'league' => '/dashboard/tournaments/create/league', 'group' => '/dashboard/tournaments/create/group'];
        }

        $values = [
            '/dashboard/teams/finance/wallet/{publicId}' => ['publicId' => '01ARZ3NDEKTSV4RRFFQ69G5FAV'],
            '/dashboard/teams/finance/wallet/{publicId}/dashboard' => ['publicId' => '01ARZ3NDEKTSV4RRFFQ69G5FAV'],
            '/dashboard/teams/finance/wallet/{publicId}/transactions' => ['publicId' => '01ARZ3NDEKTSV4RRFFQ69G5FAV'],
            '/dashboard/teams/finance/wallet/{publicId}/withdrawals' => ['publicId' => '01ARZ3NDEKTSV4RRFFQ69G5FAV'],
            '/dashboard/teams/finance/membership/{publicId}/{operation}' => ['publicId' => '01ARZ3NDEKTSV4RRFFQ69G5FAV', 'operation' => 'join'],
            '/dashboard/teams/finance/withdrawal/{publicId}/{operation}' => ['publicId' => '01ARZ3NDEKTSV4RRFFQ69G5FAV', 'operation' => 'request'],
            '/dashboard/teams/competitions/{competitionId}/operations' => ['competitionId' => $open],
            '/dashboard/teams/competitions/{competitionId}/registration' => ['competitionId' => $open],
            '/dashboard/teams/finance/competition/{competitionId}/{operation}' => ['competitionId' => $open, 'operation' => 'register'],
            '/dashboard/teams/finance/gateway/quote/{competitionId}' => ['competitionId' => $open],
            '/dashboard/teams/finance/gateway/pay/{intentId}' => ['intentId' => '00000000-0000-4000-8000-000000000001'],
            '/dashboard/teams/finance/gateway/complete/{intentId}' => ['intentId' => '00000000-0000-4000-8000-000000000001'],
            '/dashboard/teams/finance/dissolve/{publicId}' => ['publicId' => '01ARZ3NDEKTSV4RRFFQ69G5FAV'],
            '/dashboard/teams/match-operations/{kind}/{id}' => ['kind' => 'elimination', 'id' => Seeded::MATCH_ELIMINATION_UUID],
            '/admin/teams/finance/withdrawals/{requestId}' => ['requestId' => 1],
            '/admin/teams/competitions/{competitionId}' => ['competitionId' => $open],
            '/admin/teams/competitions/{competitionId}/settle' => ['competitionId' => $open],
            '/admin/teams/{publicId}' => ['publicId' => '01ARZ3NDEKTSV4RRFFQ69G5FAV'],
            '/admin/teams/{publicId}/lifecycle' => ['publicId' => '01ARZ3NDEKTSV4RRFFQ69G5FAV'],
            '/teams/{publicId}' => ['publicId' => '01ARZ3NDEKTSV4RRFFQ69G5FAV'],
            '/teams/{publicId}/follow' => ['publicId' => '01ARZ3NDEKTSV4RRFFQ69G5FAV'],
            '/dashboard/teams/{publicId}/dissolve' => ['publicId' => '01ARZ3NDEKTSV4RRFFQ69G5FAV'],
            '/dashboard/teams/{publicId}/edit' => ['publicId' => '01ARZ3NDEKTSV4RRFFQ69G5FAV'],
            '/dashboard/teams/{publicId}' => ['publicId' => '01ARZ3NDEKTSV4RRFFQ69G5FAV'],
            '/@{username}'                               => ['username' => Seeded::MEMBER],
            '/u/{username}'                              => ['username' => Seeded::MEMBER],
            '/u/{id}/action'                             => ['id' => Seeded::MEMBER], // the controller expects a username
            '/u/block/{user}'                            => ['user' => Seeded::VERIFIED_ID],
            '/u/unblock/{user}'                          => ['user' => Seeded::VERIFIED_ID],
            '/admin/badwords/destroy/{badWord}'          => ['badWord' => 1],
            '/admin/blog/post/{id}/edit'                 => ['id' => Seeded::BLOG_PUBLISHED_ID],
            '/admin/discount/destroy/{id}'               => ['id' => 1],
            '/admin/discount/edit/{plan}'                => ['plan' => 1],
            '/admin/discount/update/{plan}'              => ['plan' => 1],
            '/admin/games/{id}/edit'                     => ['id' => Seeded::GAME_ID],
            '/admin/groups/adduser/{roleId}'             => ['roleId' => fn () => self::roleId()],
            '/admin/groups/permissions/{roleId}'         => ['roleId' => fn () => self::roleId()],
            '/admin/pages/{id}/edit'                     => ['id' => Seeded::PAGE_ID],
            '/admin/plans/destroy/{id}'                  => ['id' => Seeded::PLAN_ID],
            '/admin/plans/edit/{plan}'                   => ['plan' => Seeded::PLAN_ID],
            '/admin/plans/update/{plan}'                 => ['plan' => Seeded::PLAN_ID],
            '/admin/reports/{id}'                        => ['id' => self::REPORT_ID],
            '/admin/tickets/{id}'                        => ['id' => Seeded::TICKET_ID],
            '/admin/tournaments/{id}'                    => ['id' => $open],
            '/admin/tournaments/{id}/review'             => ['id' => Seeded::COMPETITION_PENDING],
            '/admin/tournaments/{id}/approval'           => ['id' => Seeded::COMPETITION_PENDING],
            '/admin/tournaments/{id}/slider'             => ['id' => $open],
            '/admin/users/{id}/edit'                     => ['id' => Seeded::MEMBER_ID],
            '/admin/users/{id}/delete'                   => ['id' => Seeded::MEMBER_ID],
            '/api/blog/delete/{commentId}'               => ['commentId' => Seeded::COMMENT_ID],
            '/api/blog/{slug}'                           => ['slug' => $blog],
            '/api/blog/{slug}/comments'                  => ['slug' => $blog],
            '/api/blog/{slug}/report'                    => ['slug' => $blog],
            '/api/chat/create/{id}'                      => ['id' => Seeded::ORGANIZER_ID],
            '/api/competitions/{slug}'                   => ['slug' => Seeded::COMPETITION_SLUGS[$open]],
            '/api/games/{game_id}'                       => ['game_id' => Seeded::GAME_ID],
            '/api/games/{game_id}/categories'            => ['game_id' => Seeded::GAME_ID],
            '/api/pay/{order_id}/complete'               => ['order_id' => 999999],
            '/api/tournaments/{id}/action'               => ['id' => $open],
            '/api/tournaments/{slug}'                    => ['slug' => Seeded::COMPETITION_SLUGS[$open]],
            '/api/{slug}'                                => ['slug' => Seeded::PAGE_SLUG],
            '/blog/category/{slug}'                      => ['slug' => 'test-news'],
            '/blog/delete/{commentId}'                   => ['commentId' => Seeded::COMMENT_ID],
            '/blog/{slug}'                               => ['slug' => $blog],
            '/blog/{slug}/comments'                      => ['slug' => $blog],
            '/callback/{payment_id}'                     => ['payment_id' => 'unknown-payment'],
            '/captcha/api/{config?}'                     => ['config?' => 'flat'],
            '/captcha/{config?}'                         => ['config?' => 'flat'],
            '/chat-media/{message}/{variant}'            => ['message' => '00000000-0000-4000-8000-000000000c02', 'variant' => 'original'],
            '/dashboard/ban-users/delete/{id}'           => ['id' => 1],
            '/dashboard/checkout/request/{user}'         => ['user' => Seeded::MEMBER_ID],
            '/dashboard/competitionCoupon/{id}'          => ['id' => 1],
            '/dashboard/complaint/{complaint_id}'        => ['complaint_id' => self::COMPLAINT_ID],
            '/dashboard/matches/{competition_id}'        => ['competition_id' => Seeded::COMPETITION_ELIMINATION],
            '/dashboard/settings/set-token/{type}'       => ['type' => 'phone'],
            '/dashboard/tickets/{ticket_id}'             => ['ticket_id' => Seeded::TICKET_ID],
            '/dashboard/tournaments/AT{id}'              => ['id' => $open],
            '/dashboard/tournaments/cansel/{id}'         => ['id' => $open],
            '/dashboard/tweets/{id}'                     => ['id' => Seeded::TWEET_ID],
            '/dev-login/{id}'                            => ['id' => Seeded::MEMBER_ID],
            '/faq/category/{slug}'                       => ['slug' => 'test-faq-general'],
            '/faq/{slug}'                                => ['slug' => Seeded::FAQ_SLUG],
            '/g/{slug}'                                  => ['slug' => Seeded::GAME_SLUG],
            '/g/{slug}/players'                          => ['slug' => Seeded::GAME_SLUG],
            '/identity-media/{identity}/{variant}'       => ['identity' => '00000000-0000-4000-8000-000000000a01', 'variant' => 'original'],
            '/password/reset/{token}'                    => ['token' => 'test-token'],
            '/private/{user_id}/{file_name}'             => ['user_id' => Seeded::VERIFIED_ID, 'file_name' => 'missing.jpg'],
            '/r/{code}'                                  => ['code' => Seeded::SHORTLINK_CODE],
            '/rules/{slug}'                              => ['slug' => Seeded::RULE_SLUG],
            '/search/{slug}'                             => ['slug' => 'test'],
            '/t/AT{id}'                                  => ['id' => $open],
            '/t/AT{id}/action'                           => ['id' => $open],
            '/t/AT{id}/platform-id-check'                => ['id' => $open],
            '/t/at{id}'                                  => ['id' => $open],
            '/tag/{slug}'                                => ['slug' => self::TAG_SLUG],
            '/tournament/{unique_id}/participate'        => ['unique_id' => $open],
            '/{slug}'                                    => ['slug' => Seeded::PAGE_SLUG],
        ][$uri] ?? null;

        if ($values === null) {
            return null;
        }

        $path = $uri;
        foreach ($values as $name => $value) {
            $path = str_replace('{' . $name . '}', (string) value($value), $path);
        }

        return str_contains($path, '{') ? null : ['' => $path];
    }

    private static function perTournament(\Closure $path): array
    {
        $paths = [];
        foreach (Seeded::COMPETITION_SLUGS as $id => $slug) {
            $paths[$id === Seeded::COMPETITION_OPEN ? '' : $slug] = $path($id, $slug);
        }

        return $paths;
    }

    private static function roleId(): int
    {
        return (int) DB::table('roles')->where('name', Seeded::STAFF_ROLE)->value('id');
    }
}

import type { Role } from './helpers';

// Pages visited by the console/network crawl, per role. Only GET pages without side effects:
// no logout, cancel, delete, block or "read all" links.
const words = (text: string) => text.trim().split(/\s+/);

export const CRAWL: Record<string, string[]> = {
    guest: words(`
        / /tournaments /t/test-open /t/test-paid /t/test-elimination /t/test-league /t/test-group /t/test-finished
        /t/test-canceled /t/test-unofficial /t/AT3/iframe /g/dota2 /g/dota2/players /rankings /moderators /u/test_member
        /blog /blog/videos /blog/category/test-news /blog/test-published-post /faq /rules /rules/test-rule /test-page
        /about-us /contact-us /tariffs /search/test /login /login?tab=register /register /password/reset`),
    member: words(`
        / /t/test-open /t/test-paid /tournament/3/participate /dashboard /dashboard/tournament /dashboard/suggested-users
        /onboarding/games /onboarding/players /onboarding/done /profile-wizard /dashboard/wallet /dashboard/payments
        /dashboard/payments/walletTransactions /dashboard/payments/checkouts /dashboard/matches /dashboard/tickets
        /dashboard/tickets/create /dashboard/tickets/1 /dashboard/notifications /dashboard/settings /dashboard/settings/games
        /dashboard/awards /dashboard/followings /dashboard/ban-users /dashboard/block/list /dashboard/complaint /dashboard/pro
        /dashboard/head-to-head /dashboard/tournaments /dashboard/tournaments/plays /dashboard/tournaments/followings
        /dashboard/tournaments/followings/blogs /chats /@test_member /@test_verified /faq/create`),
    organizer: words(`
        /dashboard /dashboard/tournaments /dashboard/tournaments/create /dashboard/tournaments/AT1 /dashboard/tournaments/AT2
        /dashboard/tournaments/AT3 /dashboard/tournaments/AT6 /dashboard/tournaments/AT7 /dashboard/tournaments/AT8
        /dashboard/tournaments/AT9 /dashboard/tournaments/AT11 /dashboard/competitionCoupon /dashboard/competitionCoupon/add
        /t/test-draft /t/test-private`),
    verified: words(`/dashboard/tournaments/create /dashboard/tournaments/create/1 /dashboard/settings`),
    delegate: words(`/dashboard /dashboard/tournaments/AT3`),
    staff: words(`/admin/home /admin/users /admin/users/2/edit /admin/tickets /admin/tickets/1`),
    god: words(`
        /admin/home /admin/users /admin/users/2/edit /admin/settings /admin/theme-options /admin/tournaments
        /admin/tournaments/2/review /admin/financial /admin/frozenAssets /admin/wallTransactions /admin/income /admin/badwords
        /admin/checkouts /admin/notifications /admin/notifications/add /admin/identify /admin/comments /admin/comments/reports
        /admin/plans /admin/discount /admin/games /admin/games/add /admin/games/1/edit /admin/games/categories
        /admin/games/consoles /admin/blog /admin/blog/add /admin/blog/post/1/edit /admin/blog/categories /admin/reports
        /admin/pages /admin/pages/add /admin/pages/1/edit /admin/nav-menus /admin/tickets /admin/tickets/categories
        /admin/faq/questions /admin/faq/categories /admin/groups /admin/rules /admin/locations /admin/visits`),
};

// Used to tell the report which features a changed page belongs to. First match wins.
const FEATURES: [RegExp, string][] = [
    [/^\/$/, 'PUB-01'], [/^\/tournaments/, 'PUB-02'], [/^\/t\/AT|^\/t\//, 'PUB-03'], [/^\/tournament\//, 'TRN-04'],
    [/^\/g\//, 'PUB-04'], [/^\/rankings/, 'PUB-05'], [/^\/moderators/, 'PUB-06'], [/^\/(search|tag)/, 'PUB-07'],
    [/^\/(about-us|contact-us|test-page|tariffs)/, 'PUB-08'], [/^\/(u|@)/, 'COM-01'], [/^\/@/, 'COM-01'], [/^\/blog/, 'CNT-01'],
    [/^\/faq/, 'CNT-03'], [/^\/rules/, 'CNT-04'], [/^\/login/, 'AUTH-01'], [/^\/register/, 'AUTH-02'], [/^\/password/, 'AUTH-03'],
    [/^\/(onboarding|profile-wizard)/, 'ACC-01'], [/^\/dashboard\/settings/, 'ACC-02'], [/^\/dashboard\/(wallet|payments)/, 'PAY-10'],
    [/^\/dashboard\/pro/, 'PAY-07'], [/^\/dashboard\/competitionCoupon/, 'PAY-11'], [/^\/dashboard\/matches/, 'MAT-01'],
    [/^\/dashboard\/complaint/, 'MAT-04'], [/^\/dashboard\/tickets/, 'SUP-01'], [/^\/dashboard\/notifications/, 'NOT-01'],
    [/^\/dashboard\/awards/, 'DASH-02'], [/^\/dashboard\/(followings|ban-users|block)/, 'DASH-03'],
    [/^\/dashboard\/head-to-head/, 'DASH-04'], [/^\/dashboard\/tournaments\/(create|AT)/, 'TRN-01'],
    [/^\/dashboard\/tournaments/, 'DASH-05'], [/^\/dashboard/, 'DASH-01'], [/^\/chats/, 'COM-06'],
    [/^\/admin\/users/, 'ADM-02'], [/^\/admin\/groups/, 'ADM-03'], [/^\/admin\/checkouts/, 'ADM-04'],
    [/^\/admin\/(plans|discount)/, 'ADM-05'], [/^\/admin\/(financial|frozenAssets|wallTransactions|income)/, 'ADM-06'],
    [/^\/admin\/identify/, 'ADM-07'], [/^\/admin\/tournaments/, 'ADM-08'], [/^\/admin\/(comments|reports|badwords)/, 'ADM-09'],
    [/^\/admin\/(tickets|notifications)/, 'ADM-10'], [/^\/admin\/(blog|pages|faq|rules)/, 'ADM-11'],
    [/^\/admin\/(games|locations)/, 'ADM-12'], [/^\/admin\/(settings|theme-options|nav-menus)/, 'ADM-13'], [/^\/admin/, 'ADM-01'],
];

export const featureOf = (path: string) => FEATURES.find(([pattern]) => pattern.test(path))?.[1] ?? 'INF-07';
export type CrawlRole = Role;

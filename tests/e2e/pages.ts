import type { Role } from './helpers';

/** [name, path, role, feature ids] */
export type PageEntry = [string, string, Role, string];

// The high-value pages that get a desktop and a mobile screenshot (plan 7.2).
export const VISUAL: PageEntry[] = [
    ['home', '/', 'guest', 'PUB-01'],
    ['tournaments', '/tournaments', 'guest', 'PUB-02'],
    ['tournament-open', '/t/test-open', 'guest', 'PUB-03'],
    ['tournament-paid-member', '/t/test-paid', 'member', 'PUB-03 TRN-04'],
    ['tournament-elimination', '/t/test-elimination', 'guest', 'PUB-03 TRN-10'],
    ['tournament-league', '/t/test-league', 'guest', 'PUB-03 TRN-10'],
    ['tournament-group', '/t/test-group', 'guest', 'PUB-03 TRN-10'],
    ['tournament-finished', '/t/test-finished', 'guest', 'PUB-03 TRN-11'],
    ['tournament-canceled', '/t/test-canceled', 'guest', 'PUB-03 TRN-06'],
    ['game', '/g/dota2', 'guest', 'PUB-04'],
    ['rankings', '/rankings', 'guest', 'PUB-05'],
    ['profile', '/u/test_member', 'guest', 'COM-01'],
    ['blog', '/blog', 'guest', 'CNT-01'],
    ['blog-single', '/blog/test-published-post', 'guest', 'CNT-01'],
    ['faq', '/faq', 'guest', 'CNT-03'],
    ['rules', '/rules', 'guest', 'CNT-04'],
    ['tariffs', '/tariffs', 'guest', 'PUB-08 PAY-07'],
    ['login', '/login', 'guest', 'AUTH-01'],
    ['register', '/login?tab=register', 'guest', 'AUTH-02'],
    ['onboarding-games', '/onboarding/games', 'member', 'ACC-01'],
    ['dashboard', '/dashboard', 'member', 'DASH-01'],
    ['wallet', '/dashboard/wallet', 'member', 'PAY-06'],
    ['payments', '/dashboard/payments', 'member', 'PAY-10'],
    ['my-matches', '/dashboard/matches', 'member', 'MAT-01'],
    ['tickets', '/dashboard/tickets', 'member', 'SUP-01'],
    ['ticket-single', '/dashboard/tickets/1', 'member', 'SUP-01'],
    ['chats', '/chats', 'member', 'COM-06'],
    ['notifications', '/dashboard/notifications', 'member', 'NOT-01'],
    ['settings', '/dashboard/settings', 'member', 'ACC-02'],
    ['my-tournaments', '/dashboard/tournaments', 'organizer', 'DASH-05'],
    // the organizer has not passed identity checks, so only the verified user reaches this page
    ['create-tournament', '/dashboard/tournaments/create', 'verified', 'TRN-01'],
    ['manage-tournament-open', '/dashboard/tournaments/AT3', 'organizer', 'TRN-01 TRN-13'],
    ['manage-tournament-elimination', '/dashboard/tournaments/AT6', 'organizer', 'TRN-11 MAT-03'],
    ['admin-dashboard', '/admin/home', 'god', 'ADM-01'],
    ['admin-users', '/admin/users', 'god', 'ADM-02'],
    ['admin-user-edit', '/admin/users/2/edit', 'god', 'ADM-02'],
    ['admin-settings', '/admin/settings', 'god', 'ADM-13'],
    ['admin-tournaments', '/admin/tournaments', 'god', 'ADM-08'],
    ['admin-review', '/admin/tournaments/2/review', 'god', 'ADM-08 TRN-03'],
    ['admin-tickets', '/admin/tickets', 'god', 'ADM-10'],
];

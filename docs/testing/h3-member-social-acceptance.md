# H.3 consolidated acceptance

PR #263 includes H.3.1 (#262) and H.3.2. Merge only after consolidated checks succeed. No migrations required.

## Operational checks

- Open `/teams`, select a public team and open `?tab=members`. Verify avatar, role, same-game score, profile link, responsive layout and both themes.
- Check guest login return URL; as an authenticated visitor, follow/unfollow a public user and request/cancel a private follow. Reload and verify persisted state.
- Verify self and blocked-pair social controls are absent, and message opens the existing chat page. Direct chat endpoint block enforcement is a separate audit concern.
- Verify pagination, tab switching and realtime refresh preserve the member list and do not duplicate follow mutations.
- Review PHPUnit and modern frontend checks for the consolidated head. Run browser acceptance before closing issue #251.

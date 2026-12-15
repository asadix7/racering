# Phase 00.8 — Match time proposal identifier compatibility

- Scope: explicitly approved infrastructure fix; separate from Trello #1 implementation.
- Baseline: `e7c0796d77d66ac79076bd75c82ac81f0a15fc45` (fork main).
- Evidence: [post-merge Standard run](https://github.com/DenaSon/atorit/actions/runs/49607303787), Backend Feature failure in MatchDeadlineTest, expected unconfirmed, actual none.
- Original schema: matches.id is CHAR(36), league_matches.id and group_matches.id are BIGINT UNSIGNED. The 2024 match_time_conversations migration used morphs(), creating a BIGINT UNSIGNED matchable_id. MySQL strict mode is disabled in this application, so a UUID may be coerced or truncated; matching can be accidental. The exact extent of historical corruption is unknown.
- The result proposal table already uses a string matchable_id. Preserve that mixed-identifier pattern for time proposals.

## Change and evidence

1. Test-only candidate `d88d87b4eb9c794fd9210a106116facb1aab2f84` (supersedes `80ad2edd` after correcting a PHP namespace syntax error) on fix/match-time-identifier-red: a fixed UUID starting with a letter, exact persisted ID, forward/inverse morph relationships, and numeric league/group morph isolation. RED execution must be checked from Actions, not inferred from code.
2. New additive migration widens only match_time_conversations.matchable_id to VARCHAR(255) with utf8mb4_unicode_ci; old migrations are unchanged. Existing non-null definition, composite index and foreign keys are retained.
3. Migration tests check conversion of old numeric rows (including the largest unsigned BIGINT), index preservation, safe numeric rollback and refusal of UUID/noncanonical/overflow values. Test DDL runs only on the isolated seeded test database.
4. Schema baseline changes only the affected column type and collation; all previous behavioral assertions remain.
5. Full CI is requested via the final commit message. Confirm actual RED/GREEN reports and all required jobs before merge; separately report KnownBugs rather than claiming they are fixed.

## Deployment and historical data

This change does not repair previously truncated identifiers. It preserves stored numeric values as their decimal text, not the original UUID if information was already lost. No historical data updates, deletes, guessed associations, or production access are authorized.

Before any separately authorized deployment: take a complete, restorable database backup and verify it; rehearse migration on a copy; measure table size/DDL lock duration and plan a maintenance window; stop all writers (including workers and scheduled jobs) during DDL. Capture row count and numeric values/IDs and compare after migration. Production data inspection and any manual reconciliation are the owner's separate responsibility.

Read-only diagnostic example (run manually only on an authorized copy):
```sql
SELECT matchable_type, COUNT(*) AS rows_count
FROM match_time_conversations
GROUP BY matchable_type;

SELECT c.id, c.matchable_id, c.participant_id, c.user_id
FROM match_time_conversations c
LEFT JOIN matches m ON m.id = CAST(c.matchable_id AS CHAR)
WHERE c.matchable_type = 'Match' AND m.id IS NULL;
```
The second query identifies unresolved references for the known Match morph alias; it is not proof of corruption, and does not infer a replacement. Review other stored morph types separately.

Rollback narrows only if every stored ID is a canonical unsigned BIGINT string within range. If a UUID or another non-round-trippable value exists, rollback intentionally aborts before DDL; do not force it. Writes must remain stopped during the guard and ALTER to avoid races. Use a reviewed forward fix or backup recovery with an explicit data reconciliation plan if rollback is blocked. Restoring a backup may discard subsequent writes.

No deployment, production migration, auto-repair, or modification of the teams feature branch is part of this fix. After passing CI and review, merge only into the fork, synchronize the task branch, and record the actual verified baseline before Phase 01.1.

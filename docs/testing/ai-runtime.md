# Shared AI runtime workflow

Applies to ChatGPT, Codex and OpenCode. No client-specific settings or credentials.

## Retrieval
- Pin repository reads to a verified head SHA. List paths first, filter to affected consumers and read targeted ranges; expand where required for correctness. Do not fetch recursive trees, complete diffs or historical documents unless needed. Batch independent reads where supported and project results to needed fields before returning them to the model.
- Use current module checkpoint, then requirement and code. Verify checkpoint freshness against main/PR metadata. Never trust a stale checkpoint as approval.
- Read skill once per unchanged revision; load relevant rule sections only. Preserve stable instruction prefixes for provider-managed caching; caching is not guaranteed. Avoid repeating large tool schemas if the interface already exposes them.
- Use the lowest capable model for routine work; use deeper reasoning for security, money, concurrency and architecture. Never reduce coverage to fit a token budget.

## CI
Local authenticated GitHub CLI: python3 tests/tools/ai-ci.py RUN_ID --sha EXPECTED_SHA
For PR runs GitHub may use a merge commit: independently resolve the actual candidate, then supply the run head SHA. The helper is read-only and returns job results and failed step names, not logs. For failed jobs use gh run view RUN_ID --job JOB_ID --log-failed; consult failure-summary.json in existing artifacts where useful. In ChatGPT connector workflows, request equivalent run/job metadata and project fields before returning output. Do not treat skipped, cancelled or pending checks as passes. Never paste secrets or customer data. No automatic retry loops.

## Handoff
Only when a session must end or context is pruned, preserve this compact record in the conversation or an authorized PR note; do not create a file per task:
- Objective / acceptance criteria / approved constraints
- Base and candidate SHA; branch / PR
- Changed paths and direct consumers
- Decisions and unresolved policy
- CI run ID, job, step, exact error/test/file:line; verified vs unverified
- Next action

Revalidate SHA and changed assumptions before resuming; retrieve missing evidence only. Keep relevant security and regression findings even if longer than the summary.

## Measurement
Compare equivalent tasks, model/provider, starting context, cache state and test scope. Record input/output/cache tokens when the client exposes them, tool calls, retrieved bytes, CI attempts and outcome. Character or byte counts are only proxies; do not claim quota savings from them. Use native client statistics when available. Do not export conversations, keys, or raw logs. No telemetry or paid dependency is added.

---
name: code-review
description: "Review a diff, PR or pre-push change for security, architecture, regressions and quality."
---

# Focused code review
Review changed files and all direct consumers; expand scope for shared changes. Use AGENTS.md rather than repeating project policy.
- Git hygiene: inspect status/diff against base; no unrelated edits, credentials, runtime data, uploads or accidental generated files. Generated assets must come from source. Never blindly accept snapshots.
- Architecture: follow sibling patterns, review controller/service boundaries, routes, guards, policies, form validation, events/jobs, cache and API contracts. Preserve RTL and escaped Blade output.
- Security: check authentication, authorization, ownership/tenant boundaries (IDOR), validation, mass assignment, upload paths/types, signed URLs, SQL injection, SSRF, redirects, rate limits, CSRF/session handling and secret exposure. Use scoped static/secret scans when available, redact findings; revoke exposed credentials.
- Logic: trace null/empty/zero cases, transactions, race conditions, idempotency, ledger/money, time/Jalali behavior and notification side effects. Check N+1, query indexes, pagination and bounded data access.
- Migrations: deployment order, existing rows, additive changes, defaults, backfill, rollback and indexes; preserve schema snapshots. UI: check scoped styles, accessibility, responsive RTL and consumers; conditional framework checks only if actually used.
- Verify regression tests assert changed behavior. CI owns full PHPUnit, static checks, builds and dependency audits; local syntax/targeted checks only when useful. For changed lockfiles or infrastructure inspect relevant security diagnostics.
- Report severity, file:line, evidence and fix; list verified checks and skipped/unverified risks. Preserve exact failures and findings before pruning. Do not claim a green result without evidence.

# H.1.3 — Safe Redis rollout (Runflare)

Operator confirmed the Redis cache connection can write/read/delete a temporary key, both default and cache connections respond to ping, and a temporary atomic cache lock can be acquired/released. No credentials are recorded here. These checks do not prove durability, eviction policy or behavior across replicas.

## H.1.3a — Deployment cache safety

The startup hook previously ran `php artisan optimize:clear`, which also clears the configured application cache store. For Redis this can flush the cache database regardless of key prefix, removing shared rate-limit counters and scheduler mutexes during a deployment. Local framework cache artifacts are now cleared explicitly; the existing optimization exclusions, upload handling, permissions and asset build remain unchanged. Do not run `cache:clear`, `optimize:clear` (without excluding cache), `schedule:clear-cache`, FLUSHDB or FLUSHALL as a routine deployment step. Review any external panel hooks separately.

Deploy this fix with current drivers first. Verify all instances run the new hook before enabling shared Redis cache. Do not change session/queue drivers in the same rollout.

## H.1.3b — Cache cutover

Keep `SESSION_DRIVER=database` and the existing queue driver. Set `CACHE_DRIVER=redis` consistently on all application instances and restart/redeploy; retain existing Redis credentials and database indices (default=0, cache=1). Use `php artisan config:clear` if needed. No new SQL migrations are required.

Confirm effective cache and session drivers, test a uniquely named temporary cache key with short TTL, and acquire/release a uniquely named short-lived lock. Repeat across a controlled deployment and verify the cache key survives while it is still within TTL. Verify authenticated registration, OTP, login, and normal pages; check logs for errors. Do not expose keys, credentials, payloads or real OTPs. Existing file-cache rate limits are not migrated; choose a controlled cutover and avoid mixed cache backends during rollout. Rollback: restore prior cache driver consistently if needed, without flushing Redis.

## Later stages

Before moving sessions or queues, verify Redis persistence, backup/restore, memory limits and noeviction policy for durable state, separate connections/databases (or separate services), queue worker supervision and drain plan. Logical Redis databases do not isolate memory or eviction. A shared cache flush is not a safe invalidation method even with prefixes. Retain SQL sessions until that separate stage is approved.

H.1.3a does not change ENV, authentication, rate limiting, queue semantics, or the UserActivity middleware. The startup regression test checks shell syntax and the exact local Artisan command chain; live deployment and registration acceptance remain operational checks.

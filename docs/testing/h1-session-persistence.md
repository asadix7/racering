# H.1.1 — Session persistence incident (#247)

## Source findings
- Web guard is session-based; login checkbox submits 'on' and both password and OTP confirmation pass the stored boolean to Laravel Auth. The new four-case regression tests cover issuance/non-issuance of the remember cookie and token (not browser restart or multi-replica restoration).
- config/session.php defaults to file storage, 120 minutes idle, secure=true, http_only=true, same_site=null, expire_on_close=false. Effective environment values may differ.
- post-start.sh verifies the uploads mount but only creates storage/framework/sessions; it does not establish persistence/shared access for that directory. This is a strong deployment hypothesis, not a confirmed production root cause.
- Explicit logout, account restrictions, password changes and expected expiration must remain effective. Do not extend session lifetime or alter cookie security just to hide the symptom.

## Read-only production diagnosis
Run from /var/www in the actual PHP application container. Share only the following allowlisted configuration (no APP_KEY, tokens, cookies, connection passwords, or full .env):

    php artisan tinker --execute='dump(["driver"=>config("session.driver"),"lifetime_minutes"=>config("session.lifetime"),"domain"=>config("session.domain"),"cookie"=>config("session.cookie"),"path"=>config("session.path"),"secure"=>config("session.secure"),"http_only"=>config("session.http_only"),"same_site"=>config("session.same_site"),"expire_on_close"=>config("session.expire_on_close"),"guard"=>config("auth.defaults.guard"),"remember_token_column"=>\Illuminate\Support\Facades\Schema::hasColumn("users","remember_token")]);'

    hostname
    findmnt -T /var/www/storage/framework/sessions -o TARGET,FSTYPE

If findmnt is unavailable, inspect mount metadata via the deployment dashboard. Confirm replica count, pod replacement times, session store persistence and APP_KEY stability across replicas/releases privately (never send key values). Check whether loss occurs only after deployments or idle time and whether remember was checked. Browser developer tools: record cookie names, domain, path, expiration, Secure/HttpOnly/SameSite flags only; never copy cookie values. Use a dedicated test account, not a customer account.

## Decision gate
If file storage is ephemeral or replica-local, prefer an existing durable shared Redis/database session backend, subject to availability, migration and configuration review. If domain or remember cookie handling is wrong, fix the exact cause instead. Switching storage may invalidate existing sessions; plan rollout explicitly. No production configuration change in this PR. Full persistence/restart/logout tests follow once actual infrastructure is known.

## Confirmed deployment findings and selected backend (2026-12-30)

Operator confirmed: driver=file, lifetime=120, cookie=atorit_session, domain=null, Secure/HttpOnly=true, SameSite=null, expire_on_close=false, remember_token exists. The sessions directory is on the container overlay filesystem; sessions cannot survive container replacement. No Redis is available and sessions table is absent. Database sessions selected by operator. This explains loss of file sessions on replacement, not necessarily every logout with a valid remember cookie.

The additive guarded migration creates the standard Laravel database session table, with indexes on user_id and last_activity; rollback intentionally preserves it. Tests use the actual database handler with synthetic payloads to verify persistence across fresh handler instances, deletion and expiry. They do not simulate a real production container rollout.

### Rollout (after merge and deployment of migration)

1. Back up the database and ensure all application instances share the same database and stable APP_KEY.
2. While SESSION_DRIVER is still file, run php artisan migrate --force on the deployed release. Confirm sessions table and columns exist.
3. Set SESSION_DRIVER=database in the deployment environment for all application instances; keep the current cookie name, lifetime and security settings. Do not place environment secrets in Git. Redeploy/restart consistently and clear cached configuration if needed.
4. Verify config('session.driver') is database. Use a dedicated test account to log in with remember on/off, check only aggregate session counts, and verify authenticated navigation across a controlled container restart. Expect some existing sessions to require one login after the switch.
5. Verify logout and expiry still work; never export session payloads or cookie values. If rollback is needed, restore SESSION_DRIVER=file and restart consistently; do not drop the sessions table.

Database session payloads contain sensitive state; restrict database and backup access, maintain Laravel's session garbage collection, and monitor table growth. No production ENV change is performed by this PR. Cookie SameSite policy and broader OTP hardening are separate concerns.

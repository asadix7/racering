# Browser test policy (2026-12-19)

Supersedes the browser execution and snapshot portions of the older testing plans.

- Targeted: keep existing affected PHP/build checks. Blade, frontend assets and browser test changes run smoke; crawl/runner/config changes run full browser.
- Quick: existing explicit quick mode without browser.
- Standard: business suites, schema, quality, build, audits and smoke.
- Journeys: setup and existing critical journeys.
- Full/nightly: all 40 page contracts at both viewport sizes, four theme/asset checks, all 136 role/page crawl combinations and all existing journeys. Existing Surface and KnownBugs lanes remain.
- No golden screenshots or console equality snapshot. Screenshots on failure are evidence, not assertions. PHP and financial snapshots are unchanged.
- Crawl writes crawl-report.json. New internal 5xx, non-image 4xx, failed requests, exceptions, console errors, unexpected redirects, dialogs, RTL and non-admin viewport overflow block. Mobile overflow on legacy admin pages (staff/god) is a warning pending responsive redesign. Missing image files and browser-generated external WebSocket transport failures caused by isolated-network DNS/connectivity warn; same-host failures, handshake errors and application exceptions still block. External requests are informational. No vendor-specific suppression. Any full browser selection also executes all Surface contracts.
- crawl-known.json is a temporary exact role/path/event debt register migrated from the existing baseline, not an automatically accepted snapshot. Existing failures remain visible, new blocking findings fail, and disappearing exceptions are candidates for removal after reproducibility review. Never add an exception just to pass CI. Review and remediate existing server failures and missing JS independently.
- Existing shared database still requires one browser worker and no retries. No dependency or production application code changes.
- Validate the candidate with selector self-tests, policy unit tests, and full browser run. Skipped checks are not passes.

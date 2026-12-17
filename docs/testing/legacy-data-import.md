# Import restored Atorit data into the new schema

For the isolated Runflare test deployment, the restored source is
`atorit_atorOnline` and the application's destination is `mysqlkii_db`.
Both are on the same MySQL server. The destination has 128 migrations after
PR #19. Do not change the application's DB_DATABASE to the restored source.

## Before running

- Keep the original SQL dump and restored database intact. Stop web writes,
  scheduler and workers, restrict the test site to authorized staff and block
  outbound payment, SMS, push and mail. Do not expose imported personal data
  or working production user passwords on a public test domain.
- The Laravel database account needs SELECT on the restored source and its
  normal SELECT/INSERT/UPDATE/DELETE rights on the destination. If access is
  missing, a MySQL administrator can grant only SELECT on the restored schema
  to the existing application account (use its exact CURRENT_USER() account
  and host; do not change global privileges or passwords).
- The destination is disposable/seeded. This is a replacement of common
  business tables, not a merge into an active database.

## Run inside the Laravel container

```bash
php artisan legacy:import atorit_atorOnline mysqlkii_db
php artisan legacy:import atorit_atorOnline mysqlkii_db --apply
```

The first command is read-only and lists source/target counts, actions and
unmapped columns. Check the report before applying. The second command
replaces common business tables using named columns and preserves primary IDs
where present. Destination-only tables and migration history remain unchanged;
source-only tables/columns remain in the restored archive. Missing optional
destination columns use their defaults; announcement IDs are generated.
It clears transient OTP/reset/push/failed-job records instead of copying them
and clears imported remember tokens. It preserves current destination option
IDs and merges only reviewed content/business keys from the source. Gateway,
SMTP, login credentials, app URL and unreviewed keys are not imported.
It sets useCoupons to 0 where present because legacy discount rules are not
yet implemented; this is not a substitute for isolating the test application.

Only the confirmed blank invalid JSON values in users.socials and
competition_logs.additional_data become NULL. Discount owner 0 becomes NULL;
nonzero owners are preserved. BIT SMS consent is converted to an integer;
unknown consent becomes 0. No INSERT IGNORE or lossy fallback is used.
Strict conversion errors or constraint failures abort the transaction.
Foreign key checks are suspended only for the import session, then all
destination foreign keys (including composite keys) are checked before commit.
Row counts and monetary columns are compared by original ID. No DDL occurs
during apply; an error rolls back rows, although auto-increment gaps may remain.
The tool intentionally does not synchronize historical AUTO_INCREMENT counters
or claim that polymorphic references and application semantics are verified.
Review reported archive-only columns and preserved tables before applying.

## After running

- Keep the site restricted, anonymize personal data and replace production
  passwords/credentials before any general test access. Review option values
  (especially theme HTML/URLs) and all environment-level integrations.
- Existing uploads have already been copied. The chat-private migration ran
  on an empty destination, so imported chat attachments still need the
  guarded private-file conversion and URL validation; identity documents must
  also be moved out of public uploads. Verify persistent private storage
  before moving files. Do not run migrate:fresh or alter the migration ledger.
- Run php artisan optimize:clear and verify record counts, wallet/order
  balances, role access, messages, media and competition behavior before
  re-enabling any workers. Keep the restored source for reconciliation.
- Source-only historical data, unreviewed options and actual polymorphic
  relations may need additional mapping. Do not use this test import as a
  production cutover without a separate rehearsal and backup.

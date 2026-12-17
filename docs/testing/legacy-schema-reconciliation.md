# Legacy database schema reconciliation — phase 1

## Evidence and scope

Compared the source MySQL 5.7 column metadata (94 tables / 765 columns) with the
fresh MySQL 8.0 test schema (94 tables / 763 columns, 125 migrations). Counts
describe the supplied metadata, not row contents. No production data was copied.
The 2026-12-10 repair migrations were inferred from application usage; do not
rewrite their already-applied history. This phase extends the canonical fresh
schema rather than downgrading it to the old schema.

## Applied in this phase

- Preserve all six source-only business columns: discount.active,
  discount.quantity_per_user, discount.user_id, fake_matches.start_at,
  fake_matches.is_final, matches.start_at_update_count.
- The legacy discount owner is unsigned INT NOT NULL; the new column is
  nullable unsigned BIGINT with an index, matching the users.id range without
  inventing an owner or breaking current admin discount creation. No FK until
  actual owner IDs are checked. Existing legacy definitions are left alone.
- These columns preserve data; **they do not implement discount activation,
  per-user quota or ownership enforcement**. Discount::fillable and the current
  DiscountService do not enforce those fields. Imported coupons must remain
  disabled/isolated until business rules and ownership are verified.
- Keep wider fake-match names and steps; allow NULL for incomplete historical
  rows while preserving the default step on fresh installs.
- Widen competitions.start_at_update_count to unsigned INT, independently
  from matches.start_at_update_count. The historical 2025 migration is empty;
  the November 2026 repair creates the competitions counter.
- Widen 11 textual columns (announcement/blog tags to MEDIUMTEXT; nine
  others to LONGTEXT). Keep current nullability/collation. Never narrow text.
- No destructive down migrations; revert by restoring a tested backup, not by
  dropping data-bearing columns. MySQL DDL implicitly commits; stop writers.

## Remaining migration gates (not approved for automatic coercion)

| Difference | Required check / policy |
| --- | --- |
| Source-only migrationsOld | Preserve separately in the staging/archive; do not create an operational Laravel migration ledger from it. |
| Destination-only announcement.id, competition_manual_entries, competitions.elimination_mode, matches.bracket/bracket_round | Keep current schema; map source rows by named columns and confirm defaults/semantics. |
| activity_log.activity, blog_posts.postPictures, competition_logs.additional_data, pages.pagePictures, users.socials (LONGTEXT → JSON) | Count invalid JSON and inspect shape/empty strings locally; never silently replace invalid content. |
| users.receive_sms (nullable BIT → required TINYINT) | Count NULL; determine consent semantics before import. Do not enable SMS by default for legacy unknown consent. |
| discount.quantity/min_age/max_age; announcement/chats/comment_report/complaints/privileges/site_earn_log/medals identifiers or numeric fields | Check signedness, negative values, bounds, nulls and orphan references; no automatic casts. |
| orders.real_amount, orders.wallet_used | Check signed/unsigned bounds and reconcile ledger sums. |
| fake_matches.id, blog_posts.active_slider, competition_discount_codes.amount, site_earn_log.amount/type, users.rank | Check exact value domains and rounding; preserve IDs and accounting values. |
| Other nullable/default/index differences | Compare full SHOW CREATE TABLE or INFORMATION_SCHEMA.STATISTICS and KEY_COLUMN_USAGE before import; column_key alone is insufficient. |
| Source collations differ from destination | Check character encoding and collisions on unique keys before conversion. Do not globally convert collations. |
| Existing wider identifiers messages.reply_id / match_time_conversations.matchable_id | Keep current widened types; do not regress UUID support. |
| Source migration history differs | Preserve actual source ledger in staging; do not stamp it with destination migration history. Review each pending migration before any restore-and-upgrade approach. |

## Read-only preflight on an isolated restored source

Use source-column names; inspect counts, not customer data:

```sql
SELECT 'activity_log.activity' AS field, COUNT(*) AS invalid_json
FROM activity_log WHERE activity IS NOT NULL AND JSON_VALID(activity) = 0
UNION ALL SELECT 'blog_posts.postPictures', COUNT(*) FROM blog_posts
WHERE postPictures IS NOT NULL AND JSON_VALID(postPictures) = 0
UNION ALL SELECT 'competition_logs.additional_data', COUNT(*) FROM competition_logs
WHERE additional_data IS NOT NULL AND JSON_VALID(additional_data) = 0
UNION ALL SELECT 'pages.pagePictures', COUNT(*) FROM pages
WHERE pagePictures IS NOT NULL AND JSON_VALID(pagePictures) = 0
UNION ALL SELECT 'users.socials', COUNT(*) FROM users
WHERE socials IS NOT NULL AND JSON_VALID(socials) = 0;

SELECT COUNT(*) AS unknown_sms_consent FROM users WHERE receive_sms IS NULL;
SELECT COUNT(*) AS orphan_discount_owners FROM discount d
LEFT JOIN users u ON u.id = d.user_id WHERE d.user_id IS NOT NULL AND u.id IS NULL;
SELECT COUNT(*) AS inactive_discounts FROM discount WHERE active = 0;
SELECT COUNT(*) AS per_user_limited_discounts FROM discount WHERE quantity_per_user IS NOT NULL;
SELECT COUNT(*) AS negative_real_amount FROM orders WHERE real_amount < 0;
SELECT COUNT(*) AS wallet_used_overflow FROM orders WHERE wallet_used > 9223372036854775807;
SELECT COUNT(*) AS negative_discount_limits FROM discount
WHERE quantity < 0 OR min_age < 0 OR max_age < 0;
```

Before exposing the test environment: backup source and destination, restore the
source into an isolated database, disable outbound payment/mail/SMS/push,
workers and scheduling; sanitize personal data and production credentials,
review private/public storage, reconcile counts and monetary aggregates.
Run fresh-schema CI and a rehearsed upgrade/import on an isolated MySQL 8 copy.
Do not import directly into the live test schema or run migrate:fresh on a
database containing restored data. Phase 1 is not an import authorization.

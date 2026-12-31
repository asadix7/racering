# H.5.2-A — team competition finance foundation

> **مرجع جاری (2026-12-31)**: [وضعیت جاری و برنامه مصوب](trello-1-current-status.md) · [درخواست‌های تکمیلی کارفرما](trello-1-client-feedback-h7.md). هر تاریخ، درصد، وضعیت باز/انتظار یا ترتیب اجرای قدیمی در ادامه این فایل، سابقه تاریخی است؛ وضعیت ادغام و پذیرش فعلی فقط طبق این مرجع تعیین شود.

Refs #261. Baseline: merged free publication #266. Do not merge any H.5.2 PR until integrated CI and operational acceptance.

## Existing contracts (reuse, not replacement)
- TeamCompetitionRegistration validates the locked competition, game, authorization, exact quote, roster and capacity. TeamCompetitionPayment records immutable personal/team funding provenance. Team funding requires its existing flag and distinct captain capability. TeamCompetitionGateway provides existing shortfall/recharge intent; no automatic registration in a bank callback.
- TeamCompetitionAwardFunding holds organizer cash independently of legacy frozen_assets. TeamCompetitionAwardDistribution and TeamCompetitionSettlement are separate clearances; revenue split has no assumed default.
- TeamCompetitionCancellation returns remaining entry amounts to the original source and returns organizer award escrow. Existing individual flow remains outside this package.

## A changes
- Preserve the exact integer cash balance when debiting a whole-unit team entry, using a conditional database decrement under the existing lock and transaction.
- Reject legacy frozen assets even when the team prize schedule is empty; reject non-team use of the dedicated funding assertion. No migration, backfill, route, flag or UI change. New enrollment regressions cover exact integer debit/withdrawal/cancellation replay and free/paid rejection of legacy escrow without side effects.
- Paid publication stays disabled in TeamCompetitionSettings. No real money is moved by this PR alone beyond existing authorized domain operations.

## B — publication and enrollment (stack on A)
- Audit prepay/store parity, exact amounts and existing VIP limits, game/organizer eligibility, creation commission and draft replacement. Never create legacy cancellation or prize freezes for team competitions. Existing award funding must be bound to the new competition in the same transaction as creation. Approval and rejection must validate/return dedicated escrow without double refunds; rejection currently uses legacy refundCompetitionFees, so do not enable paid publication until the complete rejection path is covered.
- Preserve explicit wallet/roster quote consent, team funding permission, individual purchase guards, and free/individual flows. No automatic gateway debit/enrollment, no gift wallet involvement. Keep unsupported private/retry/restriction/SMS modes blocked.
- Verify no orphan escrow when creation fails, repeat submission, insufficient balance, stale quote, tampered direct requests, approval/rejection race and pending approval enrollment rejection.

## C — settlement and end-to-end gates (stack on B)
- Verify cancellation/replay, partial withdrawal plus remaining refund, payout and revenue settlement, vacant ranks, suspended/deleted recipient behavior, concurrent operations, ledger reconciliation and roster release. No unapproved fee split or new financial policy.
- Confirm creation commission and cancellation policy with owner before enabling financial publication. Existing feature switches remain unchanged until explicit operational approval.
- Full CI plus real browser acceptance, isolated financial concurrency tests and deployment/rollback checklist; do not run destructive tests against production. A tests are authored, not locally executed.

## C checkpoint
- Reconcile return-to-origin aggregate against settled participant payments; verify award allocation and individual/team ledger references before replay and roster clearance. Regression tests deliberately corrupt payout references and return totals and assert no new wallet mutations.
- Release gates remain: integrated CI for all three PRs, approved revenue split configuration, real gateway verification, concurrent operations and browser acceptance. Vacant prize ranks remain fail-closed pending explicit policy; no automatic redistribution. No production deployment or merge authorized.

## Merged release checkpoint — 2026-12-31 (supersedes historical no-merge notes)
#266 free publication was merged first. H.5.2-A/B/C (#267–269) and H.7.3 (#287) are now integrated in #290, main 45ead288. A exact integer debit and legacy escrow guard; B paid publication, dedicated escrow and approval/rejection; C return and payout reconciliation/idempotence. H.7.3 global withdrawal refund policy 0–100, initial approved 100%, immutable publication snapshot; organizer cancellation returns full remaining amount to original source separately. No retroactive policy changes. Existing personal/team funding authorization and explicit platform split configuration retained. Integrated CI 52926550798 passed PHPUnit, Quality, Surface, Frontend, Audit and KnownBugs; Playwright skipped; standalone Modern failed. Post-merge targeted CI 52927444937 passed. No proof of live deployment, real gateway settlement, concurrency in production, bank payout or client acceptance. Vacant ranks, suspended recipient policy, configuration and approved real-money acceptance remain open. See [current status](trello-1-current-status.md) and OP-15–20 in [acceptance](trello-1-operational-acceptance.md).

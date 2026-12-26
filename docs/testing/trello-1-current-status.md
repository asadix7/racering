# Team development — current checkpoint

Verified baseline: main 6cab612562c16569537f022a464b7396f55fd0fa (2026-12-26). This is a navigation aid, not acceptance evidence. Verify current main and PR status before choosing work; update this checkpoint in subsequent team PRs. Historical plans do not override the approved requirements.

| Slice | Status / evidence |
| --- | --- |
| 01–06.4 | Merged; see [06.4 reconciliation](trello-1-phase-06-4-review.md), PR #103. Operational acceptance remains open. |
| 07.0 | Merged #104: [ledger and reservations](trello-1-phase-07-0.md). |
| 07.1a | Merged #105: [personal enrollment and withdrawal](trello-1-phase-07-1a.md). |
| 07.1b | Merged #106: [pre-draw organizer cancellation](trello-1-phase-07-1b.md). |
| 07.1 remaining | Gateway funding, paid sporting settlement, post-draw cancellation and unresolved Q10/Q20 team funding policy. |
| 07.2a | Tariff foundation merged #108: app/Services/Team/Finance/TeamMembershipTariff.php and tests/Feature/TeamMembershipTariffTest.php. Owner-only immutable quotes, test-only. See [annual period and cash payment design](trello-1-phase-07-2a-periods.md) merged #110. See [paid request consent](trello-1-phase-07-2a-requests.md) merged #111. See [financial notices](trello-1-phase-07-2a-notifications.md) merged #112. Package 1 is in development: paid transfer, free transition, grace and expiration; verify its PR and CI. |
| 07.2b–d | Pending: expiry/grace, exceptional refunds, delegated withdrawals/KYC, financial dissolution. |
| 07.3 | Pending: prize settlement, allocation, ranking and honors. |
| 08 | Pending: integration, regression, operational acceptance and release. |

Next normal slice after financial notices: paid transfer, free conversion and remaining 07.2a policy, then 07.2b expiry/grace. Read [checklist](trello-1-implementation-checklist.md) and [requirements](trello-1-requirements-reconciliation.md) only for the affected requirement (TM-R14 / Q17 / Q23). No real-money activation, gateway integration, or invented business policy. Full CI for financial changes; skipped checks are not passes. Actual concurrency and operational acceptance are still required.


Package 1: #113 merged (paid transfer). Remaining lifecycle implementation in the follow-up PR; see [package 1](trello-1-package-01-membership.md). Verify CI before merge.

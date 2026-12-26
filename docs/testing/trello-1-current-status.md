# Team development — current checkpoint

Verified baseline: main 395ce004e67cec69abdbfea2fc5ea8437294a0ec (2026-12-26). This is a navigation aid, not acceptance evidence. Verify current main and PR status before choosing work; update this checkpoint in subsequent team PRs. Historical plans do not override the approved requirements.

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


Package 1 backend #113/#114 merged; activation pending. Package 2: see [withdrawals and refunds](trello-1-package-02-withdrawal-refund.md); verify PR and CI. IBAN checksum deferred as technical debt TD-TEAM-IBAN-01.


Package 2 #115 merged; package 3 in progress: [competition payments](trello-1-package-03-competition-payments.md). Activation remains pending.


#116 merged (paid sporting progression). Packages 3–4 integrated work begins with [settlement clearance](trello-1-package-04-settlement-dissolution.md); remaining financial distribution and production activation are open.


#117 merged. Package A begins with removal of environment-only gates on team finance and competition domain services and authorized match operations. Paid membership lifecycle scheduled. Production deployment, financial HTTP entrypoints, settlement, prizes, origin and gateway integration remain open; isolated automated tests unchanged.


Package A #118/#119 merged. Package B: [sporting ratings and honors](trello-1-package-b-ranking.md); CI and operational acceptance pending.

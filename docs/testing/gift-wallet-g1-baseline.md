# G.1 — Gift wallet characterization

Scope: legacy personal gift wallet only. No runtime source, schema, financial policy, team ledger, UI or production data changes in G.1.

## Current paths and invariants

| Path | Existing behavior / risk |
| --- | --- |
| User::getGiftWallet / updateGiftWallet | User meta key giftWallet is current balance authority. Setter replaces absolute balance; no standalone ledger. |
| Dashboard PaymentsController::invokeGiftRequest | Sender cash debit and receiver gift credit in transaction, cash history only for sender. No explicit user row locks here; recheck under consistent locks in G.2. |
| Services/Order/OrderService::processOrder | Active API order service; serializes buyer with row lock, validates server price. Preserve. Separate legacy Services/OrderService.php exists; reachability not established. |
| Payment/WalletPayment | Gift portion calculated by usableGiftAmount, deducted and stored on order. Preserve eligibility and cash/gift split. |
| Payment/CombinedPayment | Deduct gift and cash before gateway; preserve pending reservation and compensation. |
| Order/OrderWalletRefund | Returns failed/expired payment funds; zeros gift_withdraw, cash uses existing transaction check. Sequential replay covered, concurrent safety requires tests. |
| Order/OrderRefundService | Full/partial return to original sources; caller transaction required, user locked. Preserve remaining order amounts. |
| CallbackController / ExpirePendingOrders / Order status accessor | Multiple refund entry points; accessor can mutate state. Confirm consistent locks and unique operation identity, no broad refactor. |
| PaymentService::getGiftPayments / GiftTransactionEntry | History derived from orders; no incoming gift entry; partial refunds and zeroed failed-order amounts cannot be reconstructed reliably. Preserve trustworthy legacy history, deduplicate post-cutover entries. |
| Admin UserController | Financial action changes ordinary wallet; no explicit gift setter found in reviewed admin controllers. Exact admin gift credit route remains unidentified; do not invent a replacement route or assume production source is identical. |

Production evidence supplied by operator: current gift balance persisted; no corresponding cash transaction or gift-bearing order. Confirms the history gap, not the exact administrative write path. Do not backfill guessed credits or expose account identifiers in fixtures.

## Existing safety net

- Characterization/LedgerScenarioTest: cash, gateway, combined confirmed/declined/abandoned, weekly gift cap, gifts, withdrawals, cancellation, organizer funding.
- Feature/GiftTransferAmountTest: rejects zero/negative amounts, including malformed confirmation session.
- Feature/TicketPaymentSecurityTest: authoritative price, CSRF, duplicate tickets, cancellation replay, callback replay, payment allocation and weekly cap.
- Feature/GiftWalletBaselineTest (G.1): incoming gift conservation, gift-only cancellation, partial refund allocation, combined decline restoring both balances, authenticated history contract and isolation.

All tests use existing isolated MySQL gate and rolled-back fixtures; SMS and payment provider calls faked where applicable. No existing tests or snapshots weakened. Baseline tests deliberately do not assert absence of future gift ledger/history entries.

## G.2 gate

1. Identify administrative credit entry point (including potential external admin tooling); establish its authorization, delta/absolute semantics and reason.
2. Confirm green G.1 CI on exact SHA. Add targeted failing regression cases for missing incoming credit history and directly related concurrency/replay before runtime fixes.
3. Additive gift ledger only, preserve meta balance authority, atomic before/after and unique operation reference. Preserve cash reports and team finance. No fabricated historical transactions; establish explicit cutover/baseline policy.
4. Preserve current gift eligibility, limits and refund allocation. Unrelated OTP architecture, cash adjustment and policy discrepancies are separate backlog unless necessary to prevent incorrect gift mutation.
5. Confirm all active callers, scheduled expiry, partial/full refund and callback replay. Real concurrent tests require independent isolated DB connections, not the single rollback fixture.
6. No production write tests, no deploy or merge without authorization. G.3 history presentation and G.4 full acceptance separate.

Unresolved: exact administrative credit path, complete code-search inventory, concurrent behavior, full CI and operational acceptance. This document does not claim financial security certification.

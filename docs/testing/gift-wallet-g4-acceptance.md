# G.4 — concurrency and operational acceptance

Base: 49d588b (G.3 merged). This change adds independent PHP/MySQL worker tests only, with committed isolated fixtures, a common user row lock, bounded lock wait and fixture cleanup. The test bootstrap rejects non-test databases. Coverage: distinct credits, same-key replay, competing debits and conflicting replay; journal continuity, fractional legacy balances and unchanged cash balance/history are asserted. These tests exercise the ledger primitive, not complete HTTP/payment workflows. CI evidence is required before accepting them.

## Writer discovery

- `app/Services/Payment/GiftWalletLedger.php`: journaled balance authority for integrated G.2b operations.
- `app/Models/User.php::updateGiftWallet`: direct legacy setter remains.
- `app/Services/OrderService.php::processWalletPayment`: direct gift balance write still present; reachability not established. Do not remove or change until callers are verified.
- `app/Http/Controllers/Admin/UserController.php::updateWalletAndReleaseAssets`: updates cash wallet, not a verified gift credit writer.
- `app/Http/Controllers/Admin/FinancialController.php`: cash wallet reporting, not a verified gift credit writer.
- GitHub code search returned zero hits even for known symbols; this is not evidence of absence. Full deployed-source and route inventory remains required.

## Read-only operator discovery (from deployed application directory)

    grep -RInE 'updateGiftWallet|giftWallet|GiftWalletLedger' app routes resources/views
    grep -RInE 'App\\Services\\OrderService|OrderService::class|new OrderService' app routes
    php artisan route:list --path=admin

Identify the exact management screen/route used for the reported gift credit, including any external scripts or manual database edits. Do not send credentials, customer data or full environment files. Do not run PHPUnit or write test credits against production.

## Remaining acceptance gates

- Verify all reachable writers, including legacy service, actual admin credit path and any out-of-repository writers; journal only proven existing paths with correct authorization and idempotency.
- Add independent workflow-level tests for mixed callback/expiry and refund/transfer races, including cash and order state; primitive tests do not certify these.
- Run isolated full CI and verify balance/history compatibility on representative synthetic legacy data, including fractional, absent and ambiguous meta rows.
- Verify history search/pagination and realistic large-account performance; no fabricated backfill.
- Operator acceptance of the original admin credit report and deployment/migration readiness remain open. No production mutation or deployment authorization follows from this PR.

## G.4b — deployed source discovery (2026-12-30)

The operator ran the documented grep commands on the deployed application. All discovered references to OrderService outside its declarations resolve to App\\Services\\Order\\OrderService. The old App\\Services\\OrderService has no discovered caller in app, routes, config or bootstrap. All discovered active gift balance mutations use GiftWalletLedger: user gift transfer, wallet/combined ticket debit, confirmed refund and failed/expired refund. The management user edit path writes the cash wallet, not the gift wallet. No direct admin gift-credit writer was identified. Keep the legacy service unchanged for now; neither remove it nor invent a new management feature. External scripts and direct database edits are not ruled out; the original management credit report cannot be certified end-to-end without identifying that actual operation.

## G.4c — order-level concurrency and callback interleavings

Three additional independent MySQL worker tests load the same pre-race order snapshot and contend on the order row: full confirmed refund, partial confirmed refund, and duplicate expiry-style refund (same locked sequence, fixture-scoped). Assertions cover gift journal entries, cash credits, remaining amount and raw order status. These are service-level tests; the expiry worker reproduces the command's lock sequence rather than executing the entire command.

Two integration tests deterministically interleave a simulated bank verification with the actual expiry command, and a declined callback with an already confirmed raw status. For gift-bearing combined orders, a verified callback overtaken by expiry returns the confirmed gateway amount to the cash wallet once, using the existing credit description under the order lock. A stale error callback cannot demote a confirmed/refunded order. Gift and wallet reservations are returned through the existing refund service. Cash-only callback behavior is unchanged by this patch. No schema or UI change.

Limitations: deterministic callback tests are not independent simultaneous HTTP callbacks; the stale-decline test simulates the competing terminal state. A callback arriving only after expiry (before verification begins), the side-effectful Order status accessor, and broader concurrent payment initiation/reconciliation require separate review; no blanket concurrency or production certification is claimed. CI must pass on the final head. G.4d still requires legacy balance/data and history acceptance, and the original admin report remains unverified.

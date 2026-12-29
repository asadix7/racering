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

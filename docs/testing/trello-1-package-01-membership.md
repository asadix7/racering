# Package 1 — membership lifecycle

Base: merged #112. First commit: test-only paid transfer via existing SMS challenge. Exact revision and amount are bound to the existing OTP digest without new columns; new confirmation validates the same quote and current tariff. Existing destination consent, capacity, roster and source membership checks remain. Source membership deletion, destination admission, cash payment, notices and challenge completion share the outer transaction. No default refund, no real activation. Old paid history is preserved.

Remaining in package: free-tariff transition, grace renewal, effective access restriction, bounded expiry and automatic termination with independent roster locks; integration tests and acceptance. Reissue challenge after tariff change; failed payment can retry before original deadline. No automatic transfer or refund. Full CI and concurrency acceptance required.

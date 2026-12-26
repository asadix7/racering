# Packages 3–4 — settlement and dissolution

Initial integrated clearance: test-only dissolution checks real wallet balance, reserved obligations, active paid membership periods, active official roster locks, and competition/payment state. No financial distribution is inferred from sporting completion. Zero-balance teams without outstanding obligations can dissolve through the existing audited lifecycle. Production remains gated. Paid competitions and prizes remain blocked until authoritative settlement is implemented. No schema change or manual full CI.

Remaining: recipient/split policy for held entry funds, team payment origin and gateway, prize funding/allocation and award history, rank/medal policy, production UI/activation and concurrency tests. Existing financial policy ambiguity is not resolved by this commit.

Second commit: award allocation preview validates unique final ranks, exact advertised amounts, team or explicit personal shares, historical actual appearances (not current membership), and exact sum. No funding, payout, award history write or HTTP route yet. Unawarded ranks fail closed; recipient policy and pre-registration consent still need integration. Regression added to existing sporting final test.

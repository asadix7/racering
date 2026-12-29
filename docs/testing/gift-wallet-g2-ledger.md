# G.2a — additive gift wallet journal

G.1 was merged; its CI was still running at the start of this work. The admin credit entry point remains unknown. This PR intentionally introduces an internal primitive only; no existing runtime caller is switched yet. It does not fix the displayed history or record existing administrative credits.

- gift_wallet_transactions is additive and empty on deployment. No balance migration, historical backfill or modifications of existing tables.
- Existing meta remains authoritative. Signed whole-toman deltas, six decimal places for existing balances, fixed-point arithmetic, and explicit rejection of ambiguous/unsupported legacy values. Before activation, audit duplicate meta rows and precision/range compatibility read-only; do not normalize real balances automatically.
- User-row lock serializes participating operations; per-account operation key is unique. Replay with identical payload returns the prior entry; a conflicting payload is rejected. Caller must supply stable server-owned reference/key and authorize the operation. Never expose this primitive as an unrestricted endpoint.
- Caller must wrap related order and cash mutations in the same outer transaction. All writers need the same locking convention before enabling this in production; independent-connection concurrency testing still required.
- No foreign key to users in this new journal, intentionally avoiding a change to existing deletion behavior and retaining financial audit rows. No account id reuse permitted by integration.
- Rollback application code without dropping the journal; migration down refuses to delete nonempty history. Deploy schema before activating callers.
- G.2b: integrate identified admin path, gift transfer, wallet/combined payment, failed/expired and full/partial refunds, with targeted regression tests; verify legacy service reachability and idempotency for complete business operations. Do not change limits, OTP subsystem, team ledger or unrelated payment logic.
- G.3: history reader and deduplication at verified cutover. No invented historical credits.

G.2a tests cover precision, credit/debit/refund, unchanged cash, identical/conflicting replay, insufficient balance, outer rollback, account scoping and ambiguous legacy rows. Schema expectation derived from this migration; verify against real isolated MySQL CI output, not an automatically accepted snapshot. No production mutation or deployment.

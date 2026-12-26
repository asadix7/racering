# Package 3 — competition payments

Base: merged #115. This first coherent change permits test-only personal cash paid draw after validating each held payment and immutable personal origin, amount, and refund policy. Existing free draw remains supported. Organizer cancellation may follow a draw before kickoff only if no match has started, ended, recorded appearances, or result proposals. Schedule rows are retained; competition/participant cancellation and original-payer refund remain atomic and roster locks for that competition are released. No legacy settlement or prize payout invoked.

Remaining: paid sporting completion with explicit recipient and retained-fee settlement policy, post-start cancellation policy, gateway funding and team-wallet funding (Q10/Q20 scope and permission unresolved), actual activation and UI. No schema changes; no manual full CI dispatch. Package 1/2 activation remains pending. Do not mark the entire package complete.

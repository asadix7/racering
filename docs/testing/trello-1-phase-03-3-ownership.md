# 03.3a — ownership transfer

Two separately scoped SMS challenges, one for the current owner and one for the recipient, both with verified distinct phones. Five-minute common deadline, five attempts per side, request rate limits, keyed digests and single-use confirmation. Either party may reject. The second confirmation atomically revalidates the current owner, recipient membership identity and phone bindings, revokes recipient captain permissions, changes ownership and records audit history. Creator identity and existing memberships are preserved. The former owner is not automatically enrolled if previously a non-member; pending business clarification Q07/Q14. No Pro requirement imposed on transfer recipient, subscription stays with each user.

Six Feature tests; actual CI required. Separate approved provider patterns must be configured. Scheduled cleanup of expired ownership challenges, lifecycle constraints and additional concurrency/security cases remain follow-up work. No public activation or merge.

Security follow-up: distinct codes across the two sides, terminal invalidation of ineligible participants, bounded scheduled expiry and digest cleanup. Four additional regression tests cover unrelated actor, wrong-side code, departure, verification loss and expiry. Independent worker concurrency and real SMS provider verification remain release gates.

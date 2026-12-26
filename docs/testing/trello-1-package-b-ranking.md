# Package B — team sporting history and rankings

## Scope and policy
TM-R11, TM-R12 and TM-R15. Separate per-game ladders for teams and actual players in team matches; no mutation of the individual ladder or wallets. Existing UniversalRankingService team mode, default configured initial rating and K, margin of victory, daily gain cap. No money or home-advantage multiplier. Team rating uses one subject per side; player rating uses actual appearances. Higher rating is better. Medals: first gold, second silver, third bronze; other recorded placements retain honors without a medal. Only recorded historical appearances earn player honors. No bye rating, no rank inferred for unplaced participants. Formula is a design decision pending customer acceptance; no retroactive backfill of earlier matches in this slice.

## Integrity
One immutable result per match kind/id, one rating event per result and rating subject, one honor per competition and subject. All writes are within existing authorized result/finalization transactions. Sorted rating locks; migration rollback refuses existing sporting history. Legacy individual rankings and medals remain unchanged.

## Verification
Feature regression assertions, schema contract and rollback coverage. CI must validate the candidate. Existing historical matches pre-deployment are not automatically replayed. Public presentation and admin UI belong to package C.

## Read-side contracts
TeamSportingRead provides a paginated active-team leaderboard, member/owner-authorized team results and honors, and self-only player rating history and honors. No public raw match or player histories, actor IDs, wallet data or current-member inference. Public presentation remains package C. No public routes added.

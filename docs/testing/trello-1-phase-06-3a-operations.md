# Phase 06.3a operations

Test-only initial draw, non-destructive and after enrollment closes. Team group pivots use null user_id and the existing participant UUID; never copy numeric team ID into user FK. Existing individual group records are unchanged. Rollback refuses to remove nullability while team history exists. League uses double round robin including odd-team byes; group draw requires exact configured capacity. Initial knockout uses existing bracket builder. Legacy command entrypoints delegate team draws and direct legacy helpers reject teams. Public activation remains disabled. Match operations UI and integration tests follow in this branch.

Test-only authenticated match operations form: explicit result authority, opponent acceptance/rejection, organizer settlement. No routes are registered outside testing; production activation and full operational verification remain deferred.

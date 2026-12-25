# Phase 06.2a — team participant foundation

The Team morph alias uses the existing numeric participant_id and UUID participant row identity. User and Unregistered aliases remain unchanged. Team display helpers do not resolve a User sharing the numeric ID.

TeamCompetitionRegistration is deliberately internal and restricted to Laravel testing environment; no routes or production switches are provided. It serializes registration with the competition row lock and re-reads actor, game and team. Owner or explicitly authorized captain only. Free, visible, approved, open team competition with valid configuration only; paid entries, prizes, legacy personal restrictions/bans and retries are excluded until their team semantics exist. No payments, events, public activation or roster locks. Test fixtures can create published competitions without changing the existing draft-only production workflow.

06.2b will introduce official roster selection, membership eligibility and history. 06.3 covers matches and real transfer locks; 07 covers financial effects. Existing real acceptance remains phase 08.

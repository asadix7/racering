# Phase 06.3a — isolated team match settlement

Internal test-only service supports existing elimination, group and league match identities. The existing draw algorithms and personal result processing are not rewritten. Team match results must use the dedicated service, not the personal ranking path. Actual players are stored against the immutable roster revision; result and appearances commit together. Organizer or accepted result delegate only. Database-only team notices to roster players and owners, no SMS or wallet/ranking effects. Individual listener branches remain unchanged.

This is a backend slice: public bracket UI, captain submissions/disputes, stage advancement and all draw/bye paths still require team-specific integration verification before enabling public team competitions. Team results are not exposed through new routes. Transfer locks remain phase 06.3b; awards and rankings remain phase 07.

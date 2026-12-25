# Phase 06.1 — team competition configuration

Team competitions are draft-only in this phase. The existing is_team and registration_deadline columns are reused. Three nullable additive columns store starters, reserves and refund percentage (0–100). Individual competitions retain their existing defaults. Counts use the storage bounds pending product-specific limits; competition capacity is independent of roster size.

The create/draft form supports these settings. The existing registration and purchase paths reject team competitions. No participant morph, roster, financial settlement or public publication is enabled. Reopen drafts through the existing create form. Existing draft ownership is checked before mutation and deletion.

CI: targeted PHP/database tests; real browser, SMS, WebSocket and customer acceptance remain phase 08. Do not deploy or merge without review.

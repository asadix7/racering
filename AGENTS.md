# Atorit development rules (authoritative)

## Scope and safety
- Implement the requested change only. Preserve unrelated edits; inspect the diff and consumers before editing. Load impact-check for every change, and code-review before committing or pushing.
- Security, business correctness, architecture and regression coverage outrank token savings. Never expose credentials, read or print .env, use real customer data for tests, weaken assertions, or blindly accept snapshots.
- Commit/push/PR/merge only as authorized by the user. No dependency, CI policy, hosting or repository settings changes outside the approved scope.
- For simple tasks, proceed directly after impact assessment; no extra plan files, worktrees, subagents or repeated reviews. Use deeper analysis and planning for complex, financial, security or architectural work.

## Stack and conventions
- Laravel 13 with legacy Laravel 10 directory structure; PHP 8.3 compatibility is mandatory regardless of local runtime. Confirm actual versions from manifests/lockfiles when relevant.
- Main app uses Blade, Bootstrap, jQuery, Webpack and Sass; modern UI has a separate Vite/Tailwind/Alpine build. Follow the existing stack for the affected surface; do not mix pipelines. Edit sources, not generated bundles; see docs/frontend-assets.md and bin/build-modern-ui when relevant.
- Follow sibling code, reuse components, preserve Persian RTL, route names, validation, authorization and data contracts. Review migrations for safe deployment.

## Load only relevant knowledge
- Skills: .agents/skills/<name>/SKILL.md. Read impact-check before edits and code-review before final review; laravel-development for application changes; github-workflow for Git/CI; figma-pixel-perfect for design implementation. Load Boost skills/rules only for the affected domain (Laravel, testing, Socialite, conventions).
- For team development status, start with docs/testing/trello-1-current-status.md, then verify the relevant merge/head and read only linked requirements. Search docs/ and current code by task keywords; use relevant module docs, not entire document trees. Use scoped searches and file ranges, but expand to all relevant consumers. Reuse valid evidence rather than re-reading.
- Prefer Boost MCP for relevant application/schema inspection and version-sensitive docs when connected; if unavailable use current manifests, installed source or official docs. Never run database mutations via MCP against real data.
- For AI tooling maintenance only, read .ai/guidelines/atorit-project.md. AGENTS.md is hand-maintained; Boost guideline generation must remain disabled.

## Verification and CI
- GitHub Actions owns full suites, static analysis, dependency audits and build checks. Local checks are optional and focused (syntax, changed tests, UI preview/build when necessary). No full local suite by default.
- Never bypass tests/bootstrap.php: isolated MySQL Docker test stack only. Add regression tests for changed behavior; preserve existing safety gates.
- Read CI selection and exact candidate SHA; retrieve failed jobs/steps and concise diagnostic evidence, not successful logs. Fix root causes and recheck the new SHA. Skipped/unrun checks are not passes. Browser/Surface coverage is nightly or explicitly dispatched; request suitable coverage for risky changes.
- Project-neutral runtime workflow: see docs/testing/ai-runtime.md when resuming work, inspecting CI, or measuring usage. Before context pruning preserve objective, constraints, acceptance criteria, decisions, changed files, exact failed run/SHA/job/test/file/error, verification, risks and next steps. Re-fetch missing evidence only.
- Report succinctly: changes, affected consumers, verification, unverified risks and PR/CI status.

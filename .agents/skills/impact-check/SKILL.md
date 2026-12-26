---
name: impact-check
description: Mandatory on EVERY change to the Atorit project (CSS, SCSS, JS, Blade, PHP, routes, migrations, config). Assess that the change does not visually or functionally affect any other part of the website. Use before editing and before reporting a task done.
---

# Impact Check — no change may break another part of the site

Every change must be proven isolated. Run this protocol for every task, however small.

## 1. Before editing — map the blast radius

Find everything that depends on what you are about to change. Use Grep, not memory.

| You change… | Search for… |
|---|---|
| CSS class / id / selector | the class in `resources/views/**`, `resources/js/**`, and all `resources/sass/**` (other files may override or reuse it) |
| SCSS variable / mixin / placeholder | every `@import`/usage across `resources/sass/**` |
| Element/tag-level or global rule (`body`, `a`, `button`, `.btn`, `.container`, Bootstrap overrides) | assume **site-wide** impact; avoid, or scope it |
| Blade partial / component / layout | every `@include`, `@extends`, `<x-…>`, `@component` that references it |
| JS function / event handler / jQuery selector | every caller, and every element matching the selector on any page |
| Route name / URL | `route('…')`, `url()`, hardcoded hrefs, JS ajax URLs, redirects |
| Controller / model / service / policy / middleware | all callers, routes using it, other controllers, jobs, listeners, notifications, API/JSON consumers |
| Migration / column / config key | models, `$fillable`/`$casts`, seeders, queries, views reading it |
| Translation key / lang file | every `__()` / `@lang` use |

List the consumers you found. If there is more than one, the change is **shared** — treat it carefully.

## 2. While editing — keep it scoped

- Prefer a **new, component-scoped class** (e.g. `.tournament-card--compact`) over modifying a shared one.
- Nest new SCSS under the component's own wrapper; do not add unscoped element selectors.
- Do not change shared files (`general.scss`, `styles.scss`, `responsive.scss`, `header.scss`, `footer.scss`, layouts, base JS) unless the task requires it; if it does, you must check every consumer from step 1.
- Do not rename/remove classes, ids, routes, functions, or columns that anything else uses.
- Keep JS handlers delegated/scoped to the component; avoid broad selectors like `$('.btn')` or `$('input')`.
- Preserve backward-compatible behavior (default args, existing response shape, existing permissions).
- No unrelated refactors or "while I'm here" changes.

## 3. After editing — verify

**Build:** GitHub Actions owns build checks. Run the affected local build when needed for preview or required generated outputs; report if unverified.

**Visual** (use the preview/browser tools when the change is previewable):
- The target page/component looks as intended.
- Every other page/component that uses the same class, partial, or SCSS file from step 1 looks unchanged.
- Check desktop and mobile widths, and RTL layout.
- Check states: hover, focus, active, disabled, empty/loading/error, modals/dropdowns.
- Check console for JS errors and network for failed requests.

**Functional:**
- Forms submit, validation messages still show, AJAX calls succeed.
- Auth/guest/admin/moderator permissions still behave correctly.
- Redirects, flash messages, and pagination still work.
- Related queries/notifications/jobs are not broken (`php artisan route:list` / tinker / relevant tests when applicable).
- Ensure CI covers affected tests; run a focused local check only when useful and safe.

If you cannot run something (no data, no auth, no server), say exactly what you could not check.

## 4. Final report (required in your last message)

Include a short **Impact assessment**:
- **Touched:** files / selectors / functions changed.
- **Also used by:** the other pages/components/callers found in step 1 (or "none found").
- **Verified:** what you checked and how.
- **Not verified / risks:** anything left unchecked.

Never write "no side effects" without having done step 1 and step 3.

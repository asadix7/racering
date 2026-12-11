# Checking what a change affects

You need Docker running and `npm ci` done once. Nothing here touches your real database or `.env`, and nothing rewrites `public/assets`.

## The commands

```bash
bin/impact quick       # PHP syntax, static snapshots, Blade compile, asset build, CSS impact
bin/impact standard    # quick + all PHPUnit tests + known-bug list
bin/impact full        # standard + browser tests (once tests/e2e exists)
bin/impact accept      # "I reviewed the changes, they are what I wanted"
```

Which one: CSS or small view edits, `quick`. PHP, routes, migrations or packages, `standard`. Before deploying money code, layouts or an upgrade, `full`.

## Reading the report

Each run writes `build/impact/<date-time>/report.md`.

1. Read the bold first line: how many features changed or broke, and how many known bugs are open.
2. Check the **Steps** table. `skipped` means that part was **not checked**. It is not a pass.
3. **Features** lists what is affected, most important (P0) first. The IDs are explained in `docs/feature-catalog.md`.
4. **Broken** is something to fix. **Changed** is something to look at: it may be exactly what you intended.

The command ends with an error if anything failed or changed.

## Accepting changes

A "snapshot" is a saved record in `tests/__snapshots__/` of how the site behaves now. When something differs, a `.new` file appears next to it. Nothing is overwritten until you accept.

```bash
bin/impact accept                  # accept everything waiting
bin/impact accept css-selectors    # accept only one (the name shown in the report)
bin/impact accept --screenshots    # also update browser screenshots
git diff tests/__snapshots__       # see what you accepted; commit it with your change
```

Do not accept a change that records a bug as correct. Fix it, or leave it failing.

## Known bugs

Tests in `tests/KnownBugs/` describe how things *should* work, so they fail until the bug is fixed. That does not fail the run. When one starts passing, the report tells you to remove it from the list.

## CSS only

```bash
node tests/tools/css-impact.mjs
```

Takes a few seconds, needs no Docker, and prints each changed selector with the views that use it. It also reports views that point to files that do not exist.

## For whoever writes tests

- Tag tests with the feature: `#[Group('PAY-03')]`. Without a tag the report cannot name the feature.
- Tag static snapshot tests (routes, schedule, events, config and so on) with `#[Group('static')]` so `quick` runs them.
- Known-bug tests: `#[Group('known-bug')]` plus the KB id and feature id.
- Browser tests: `bin/impact full` runs `bash tests/e2e/run.sh`. Write results to `$IMPACT_RUN_DIR` (`junit-e2e.xml`, screenshot diffs as `e2e/*-diff.png`), put the feature in the test title (`@PAY-03 ...`), and handle `--update-snapshots`.

## Options

- `IMPACT_PROJECT=name bin/impact standard`: separate Docker project, so two runs do not share a database.
- `IMPACT_KEEP_DB=1`: leave the test database running afterwards.

# CI operating model

## Pre-merge

Atorit CI runs once for each PR revision (opened, synchronize or reopened), including stacked PRs. There is no push-triggered CI on feature branches or main. Use pull requests for all changes; do not directly push to main. Enable branch protection requiring the new **CI gate** and an up-to-date branch before merge. The gate rejects failed, cancelled or unexpectedly skipped selected jobs. If existing branch protection requires the old Surface, Quality, Browser or KnownBugs job names, update those requirements before merging this workflow.

The existing affected-test selector still chooses PHP Unit, Feature, Characterization, Surface, schema and changed-file syntax checks. Unknown or CI infrastructure changes deliberately fall back to standard. Frontend and audit tooling changes select their own domains. Standard/manual runs retain full quality checks; targeted PHP uses syntax and selected regression tests, with full PHPStan in the nightly run. A fresh database is seeded before independent suites, while Docker setup, Composer dependencies and the MySQL service are shared within the PHP job. The standalone schema snapshot runs only when the selected Surface suite does not already cover it. No tests use production data.

Frontend production assets are built once. The CSS impact tool reuses that build for production sizes and manifest while still making its separate, unminified development build for selector comparisons. Browser tests use the same production assets.

## Nightly and manual

The existing schedule remains 23:30 UTC (03:00 Iran time). Full nightly mode includes the entire PHP suite, schema, Surface, PHPStan, Blade compilation, dependency audits, CSS regression, Playwright visual/crawl/journeys and KnownBugs reporting. Manual Actions runs support targeted, quick, standard, journeys and full. Old push commit markers such as [ci full] no longer trigger runs: use the manual workflow instead.

## After deployment

The deployment platform is external to this repository; a merge does not prove deployment succeeded. Run the lightweight, read-only smoke script only after a successful deployment:

    bash scripts/deploy-smoke.sh https://YOUR-CANONICAL-HOST

The optional Atorit post-deployment smoke workflow can be dispatched manually or by a successful GitHub deployment_status event with an environment_url matching repository variable ATORIT_SMOKE_URL. Configure that variable as the canonical HTTPS origin without a trailing slash. If the external platform does not emit GitHub deployment events, configure its post-deploy hook to run the script directly (no GitHub runner minutes), or dispatch the workflow. No automatic external integration is assumed.

Smoke checks home/login HTML, CSS, JS and the regular font signature without authenticating, writing data, changing schemas or running PHPUnit on the live database. These checks do not replace functional regression tests, prove the exact deployed commit, or verify every backend dependency.

## Verify the optimization

Compare successful standard/targeted runs for equivalent changes and record wall-clock time and summed runner minutes separately. A standard run now shares one PHP setup for the former backend, Surface and Quality jobs; nightly still uses a separate isolated browser environment. Grouping PHP steps may increase wall time in a full run, while reducing duplicated setup and quota consumption. Do not claim a percentage saving until measured. Keep artifacts and failure reporting enabled.

#!/usr/bin/env python3
"""Deterministic, conservative CI test selection. No network or production access."""
import json
import os
from pathlib import Path
import re
import subprocess
import sys
import tempfile
import time
import unittest
from unittest.mock import patch

BUSINESS = ("Unit", "Feature", "Characterization")
SUITES = BUSINESS + ("Surface",)
COMPOSE = ["docker", "compose", "--env-file", ".env.testing", "-f", "docker-compose.test.yml"]
MONEY = ("FinancialOwnershipTest", "TicketPaymentSecurityTest", "GiftTransferAmountTest", "UnawardedPrizeTest")
COMPETITION = ("CompetitionAdminTest", "CompetitionStatusJobTest", "MatchDeadlineTest", "TicketPaymentSecurityTest", "UnawardedPrizeTest")
AUTH = ("AccountDeactivationTest", "AccountSecurityTest", "AuthenticationHardeningTest", "RouteTest")
CHAT = ("ChatReplyIdentifierTest", "PublicContentVisibilityTest")


class Plan:
    def __init__(self, available):
        self.available = available
        self.tests = {}
        self.schema = self.quality = self.frontend = self.audit = self.blade = False
        self.browser = "none"
        self.lint = set()
        self.reasons = set()
        self.level = "targeted"

    def all(self, *suites):
        for suite in suites:
            self.tests[suite] = None

    def pick(self, suite, *classes):
        # If a registered test has been renamed/deleted, widen rather than silently skip.
        if not classes or not set(classes) <= self.available[suite]:
            self.all(suite)
            self.reasons.add("Missing mapped test: run entire " + suite)
        elif suite not in self.tests:
            self.tests[suite] = set(classes)
        elif self.tests[suite] is not None:
            self.tests[suite].update(classes)

    def business(self):
        self.all(*BUSINESS)

    def broad(self, reason):
        self.business()
        self.all("Surface")
        self.schema = True
        self.reasons.add(reason)

    def mode(self, level):
        self.level = level
        self.business()
        self.schema = self.quality = self.frontend = True
        if level != "quick":
            self.audit = True
        if level == "full":
            self.all("Surface")
        if level in ("standard", "journeys", "full"):
            if self.browser != "full":
                self.browser = "smoke" if level == "standard" else level
        self.reasons.add("Explicit or conservative " + level + " execution")

    def financial(self):
        self.pick("Feature", *MONEY)
        self.pick("Characterization", "LedgerScenarioTest")

    def competition(self):
        self.pick("Feature", *COMPETITION)
        self.pick("Characterization", "TournamentEngineTest", "LedgerScenarioTest")

    def auth(self):
        self.pick("Feature", *AUTH)
        self.pick("Surface", "ApiContractTest")

    def team(self):
        self.competition()
        matches = [name for name in self.available["Feature"] if re.search("team|clan|game", name, re.I)]
        if matches:
            self.pick("Feature", *matches)
        else:
            self.business()
            self.reasons.add("New team/game code without mapped feature tests")

    def domain(self, p):
        if p == "app/console/kernel.php":
            self.pick("Feature", "DeploymentMigrationScheduleTest")
            self.pick("Surface", "StaticSurfaceTest")
        elif p == "app/jobs/updatecompetitionstatusjob.php":
            self.pick("Feature", "CompetitionStatusJobTest")
            self.pick("Characterization", "TournamentEngineTest")
        elif p.startswith(("app/observers/orderobserver", "app/observers/frozenassetsobserver", "app/observers/wallettransactionobserver", "app/services/order/", "app/services/payment/")) or re.search(r"(?:order|wallet|frozenassets|financial|payment|callback|gifttransfer|discount|payout)(?:controller|service|command|observer|\.php|/)", p):
            self.financial()
        elif re.search(r"(?:team|clan|game)(?:controller|service|command|observer|\.php|/)", p):
            self.team()
        elif p.startswith(("app/competition/", "app/models/competition/", "app/services/competition", "app/services/match/")) or re.search(r"(?:competition|tournament|match|participant|prize|ranking)(?:controller|service|command|observer|job|\.php|/)", p):
            self.competition()
        elif p.startswith(("app/http/controllers/auth/", "app/services/auth/")) or re.search(r"(?:login|register|profilewizard|password|identity|accountdeactivation|otp)(?:controller|service|command|\.php|/)", p):
            self.auth()
        elif re.search(r"(?:chat|message)(?:controller|service|observer|\.php|/)", p):
            self.pick("Feature", *CHAT)
            self.pick("Surface", "ApiContractTest")
        elif p.startswith("app/notifications/"):
            self.pick("Surface", "NotificationContractTest")
            self.business()
        elif p.startswith(("app/events/", "app/listeners/", "app/mail/")):
            self.pick("Surface", "StaticSurfaceTest", "MailAndBroadcastContractTest")
            self.business()
        else:
            return False
        self.reasons.add("Mapped application domain: " + p)
        return True

    def path(self, path, exists):
        p = path.lower()
        if p in ("tests/tools/font-assets.mjs", "tests/tools/css-impact.mjs"):
            self.frontend = True
            return
        if p.startswith(".github/") or p.startswith(("tests/tools/", "docker/", "bin/")) or p in ("phpunit.xml", ".env.testing", "docker-compose.test.yml", "docker-compose.e2e.yml", "composer.json", "composer.lock", "phpstan.neon", "phpstan-baseline.neon"):
            self.mode("standard")
            return
        if p.startswith("tests/e2e/"):
            if p.endswith(("package.json", "package-lock.json")):
                self.audit = True
            self.browser = "full" if any(part in p for part in ("crawl", "playwright.config", "run.sh")) else ("smoke" if self.browser == "none" else self.browser)
            self.reasons.add("Browser test changes run their affected browser checks")
            return
        if p.startswith("tests/__snapshots__/"):
            suffix = p.removeprefix("tests/__snapshots__/")
            if suffix.startswith("ledger/"):
                self.pick("Characterization", "LedgerScenarioTest")
            elif suffix.startswith("engine/"):
                self.pick("Characterization", "TournamentEngineTest")
            elif suffix.startswith("api/"):
                self.pick("Surface", "ApiContractTest")
            elif suffix in ("route-matrix.json", "route-matrix-writes.json", "pages.json"):
                self.pick("Surface", "RouteMatrixTest")
            elif suffix == "schema.json":
                self.schema = True
            elif suffix in ("schedule.json", "routes.json", "events.json", "morph-map.json", "config-shape.json", "container-bindings.json", "locked-packages.json", "environment-summary.json"):
                self.pick("Surface", "StaticSurfaceTest")
            elif suffix.startswith(("css", "assets")):
                self.frontend = True
            else:
                self.all("Surface")
            return
        if p.startswith("tests/knownbugs/") or p == "tests/known-bugs.php":
            self.reasons.add("KnownBugs remain nightly/report-only")
            return
        if p == "tests/feature-map.php" or p == "docs/feature-catalog.md":
            self.pick("Surface", "FeatureMapTest")
            return
        for suite in SUITES:
            if p.startswith("tests/" + suite.lower() + "/"):
                if p.endswith("test.php") and exists and re.fullmatch(r"[A-Za-z_][A-Za-z0-9_]*", Path(path).stem):
                    self.pick(suite, Path(path).stem)
                else:
                    self.all(suite)
                return
        if p.startswith("tests/"):
            self.broad("Shared test infrastructure")
            return
        if p.startswith(("docs/", "documentation/")) or p in ("readme.md", "license", "license.md", "changelog.md", ".gitignore", ".gitattributes", ".editorconfig"):
            return
        if p.startswith("database/"):
            self.business()
            self.schema = True
            self.reasons.add("Database changes: backend and schema")
        elif p.startswith(("routes/", "config/", "bootstrap/", "app/providers/", "app/http/middleware/")) or p in ("app/http/kernel.php", "artisan"):
            self.broad("Shared application infrastructure or routes")
        elif p.startswith("resources/views/"):
            self.blade = True
            if self.browser == "none":
                self.browser = "smoke"
            self.pick("Surface", "FeatureMapTest")
            if any(word in p for word in ("callback", "wallet", "payment", "financial-record", "checkout", "gift")):
                self.financial()
            elif any(word in p for word in ("team", "clan", "/games/")):
                self.team()
            elif any(word in p for word in ("tournament", "competition", "match")):
                self.competition()
            elif any(word in p for word in ("login", "register", "profile-wizard", "password")):
                self.auth()
            elif "tweet" in p or "comment" in p:
                self.pick("Feature", "TweetCommentViewTest", "PublicContentVisibilityTest")
            else:
                self.reasons.add("Unmapped or shared view: Blade compilation; full route matrix remains nightly or on application changes")
        elif p in ("build-assets.cjs", "asset-sources.cjs", "public/mix-manifest.json", "tests/tools/font-assets.mjs") or p.startswith(("resources/", "public/assets/", "public/js/", "public/css/")) or p in ("package.json", "package-lock.json", "webpack.mix.js", "webpack.config.js", "postcss.config.js", "tailwind.config.js"):
            self.frontend = True
            if self.browser == "none":
                self.browser = "smoke"
            if p in ("package.json", "package-lock.json"):
                self.audit = True
        elif p.startswith("app/"):
            if not self.domain(p):
                self.broad("Unmapped/shared application code: " + path)
        else:
            self.mode("standard")
            self.reasons.add("Unknown path: " + path)

        if exists and p.endswith(".php") and not p.endswith(".blade.php"):
            self.lint.add(path)

    def output(self):
        tests = {suite: sorted(names) if names is not None else None for suite, names in sorted(self.tests.items())}
        return {
            "level": self.level, "tests": tests, "schema": self.schema,
            "quality": self.quality, "frontend": self.frontend, "audit": self.audit,
            "browser": self.browser, "blade": self.blade and not self.quality,
            "lint": [] if self.quality else sorted(self.lint),
            "reasons": sorted(self.reasons),
        }


def inventory():
    return {suite: {p.stem for p in Path("tests", suite).rglob("*Test.php")} for suite in SUITES}


def select(paths, available, level="targeted", exists=Path.is_file):
    plan = Plan(available)
    if level != "targeted":
        plan.mode(level)
    else:
        for path in sorted(set(paths)):
            plan.path(path, exists(Path(path)))
        # Guard output size on exceptionally large changes.
        if len(plan.lint) > 200:
            plan.mode("standard")
    if plan.browser == "full":
        plan.all("Surface")
    elif "Surface" in plan.tests:
        del plan.tests["Surface"]
        plan.reasons.add("Surface contracts deferred to full execution")
    return plan.output()


def git(*args):
    return subprocess.check_output(["git", *args], stderr=subprocess.PIPE)


def changed_paths(event, name):
    head = git("rev-parse", "HEAD").decode().strip()
    if name == "pull_request":
        base = event["pull_request"]["base"]["sha"]
    elif name == "push" and event.get("ref") == "refs/heads/main":
        base = event.get("before")
        if not base or not base.strip("0"):
            raise ValueError("No previous main commit")
    elif name == "workflow_dispatch" and os.environ.get("GITHUB_REF") == "refs/heads/main":
        base = git("rev-parse", "HEAD^").decode().strip()
    else:
        # Accumulated branch diff: canceled earlier pushes cannot hide changed code.
        base = git("merge-base", "origin/main", head).decode().strip()
    git("merge-base", "--is-ancestor", base, head)
    return [os.fsdecode(p) for p in git("diff", "--name-only", "--no-renames", "-z", base, head).split(b"\0") if p]


def requested_level(event, name):
    if name == "schedule":
        return "full"
    if name == "workflow_dispatch":
        level = event.get("inputs", {}).get("level", "targeted")
        return level if level in ("targeted", "quick", "standard", "journeys", "full") else "standard"
    message = ((event.get("head_commit") or {}).get("message") or "") if name == "push" else ""
    if name == "pull_request":
        # Explicit integration checkpoint; ordinary PRs remain targeted.
        title = (event.get("pull_request") or {}).get("title") or ""
        if "[ci full]" in title:
            return "full"
    for level, markers in (
        ("full", ("[ci full]", "[ci browser]")),
        ("journeys", ("[ci journeys]",)),
        ("standard", ("[ci standard]", "[ci baseline]")),
        ("quick", ("[ci quick]",)),
    ):
        if any(marker in message for marker in markers):
            return level
    return "targeted"


def make_plan():
    event = json.loads(Path(os.environ["GITHUB_EVENT_PATH"]).read_text())
    name = os.environ["GITHUB_EVENT_NAME"]
    level = requested_level(event, name)
    try:
        paths = changed_paths(event, name) if level == "targeted" else []
        plan = select(paths, inventory(), level)
    except (subprocess.CalledProcessError, KeyError, ValueError, OSError) as exc:
        # An unavailable diff must never appear as an empty successful selection.
        plan = select([], inventory(), "standard")
        plan["reasons"].append("Diff unavailable; conservative standard fallback: " + type(exc).__name__)
    flags = {
        "backend": bool(set(plan["tests"]) & set(BUSINESS) or plan["schema"] or plan["lint"] or plan["blade"]),
        "surface": "Surface" in plan["tests"],
        **{key: plan[key] for key in ("schema", "quality", "frontend", "audit", "browser", "blade")},
    }
    encoded = json.dumps(plan, ensure_ascii=True, separators=(",", ":"))
    with open(os.environ["GITHUB_OUTPUT"], "a") as out:
        print("plan=" + encoded, file=out)
        for key, value in flags.items():
            print(key + "=" + (str(value).lower() if isinstance(value, bool) else value), file=out)
    summary = json.dumps(plan, ensure_ascii=False, indent=2)
    print(summary)
    with open(os.environ["GITHUB_STEP_SUMMARY"], "a") as out:
        print("## CI selection\n\nSelected tests only; skipped checks are not passes.\n\n```json\n" + summary + "\n```", file=out)


def php(*args, no_deps=False):
    return subprocess.call(COMPOSE + ["run", "--rm", "-T"] + (["--no-deps"] if no_deps else []) + ["php", *args])


def suite_args(suite, names):
    args = ["vendor/bin/phpunit", "--testsuite", suite, "--exclude-group", "known-bug", "--fail-on-empty-test-suite", "--log-junit", "build/ci/junit-" + suite + ".xml"]
    if names is not None:
        if not names or any(not re.fullmatch(r"[A-Za-z_][A-Za-z0-9_]*", name) for name in names):
            raise ValueError("Invalid/empty test selection")
        args += ["--filter", r"/(?:^|\\)(?:" + "|".join(names) + r")::/"]
    return args


def mysql(*args, **kwargs):
    # This service is the disposable MySQL in the internal Compose test network.
    return subprocess.call(COMPOSE + ["exec", "-T", "mysql-test", *args], **kwargs)


def dump_baseline(path):
    # Include the database DROP/CREATE statements: tables created by a previous
    # suite must not survive the reset. Never cache this SQL across CI runs.
    with path.open("wb") as out:
        return mysql("mysqldump", "--user=root", "--databases", "atorit_test",
                     "--add-drop-database", "--single-transaction", "--no-tablespaces",
                     "--set-gtid-purged=OFF", "--routines", "--events", "--triggers",
                     stdout=out)


def restore_baseline(path):
    with path.open("rb") as source:
        return mysql("mysql", "--user=root", stdin=source)


def run_backend(plan):
    result = 0
    if plan["lint"]:
        result |= int(php("sh", "-c", 'for f do php -l "$f" || exit 1; done',
                          "sh", *plan["lint"], no_deps=True) != 0)

    # Check the schema immediately after the real migrations, before any suite
    # mutates it. Preserve all original suite selections and JUnit reports.
    tasks = []
    if plan["schema"]:
        tasks.append(("Schema", ["vendor/bin/phpunit", "tests/Surface/SchemaSnapshotTest.php",
                                 "--log-junit", "build/ci/junit-schema.xml"]))
    for suite in BUSINESS:
        if suite in plan["tests"]:
            tasks.append((suite, suite_args(suite, plan["tests"][suite])))
    if not tasks:
        return result

    # A single-suite selection needs no snapshot. Multi-suite runs get a fresh
    # schema + seeded data restored before every subsequent suite.
    with tempfile.TemporaryDirectory(prefix="atorit-ci-baseline-") as directory:
        baseline = Path(directory) / "baseline.sql"
        started = time.monotonic()
        if php("php", "artisan", "migrate:fresh", "--seed", "--seeder=TestBaselineSeeder", "--force"):
            return 1
        print(f"CI timing: migrate and seed {time.monotonic() - started:.2f}s", flush=True)

        if len(tasks) > 1:
            started = time.monotonic()
            if dump_baseline(baseline) or not baseline.stat().st_size:
                print("Could not create disposable DB baseline", file=sys.stderr)
                return 1
            print(f"CI timing: dump baseline {time.monotonic() - started:.2f}s", flush=True)

        for index, (suite, args) in enumerate(tasks):
            if index:
                started = time.monotonic()
                if restore_baseline(baseline):
                    print(f"Could not reset database before {suite}", file=sys.stderr)
                    return 1
                print(f"CI timing: restore before {suite} {time.monotonic() - started:.2f}s", flush=True)
            started = time.monotonic()
            result |= int(php(*args, no_deps=True) != 0)
            print(f"CI timing: {suite} including container overhead {time.monotonic() - started:.2f}s", flush=True)
    return result


def run_selected(kind):
    plan = json.loads(os.environ["CI_PLAN"])
    if kind == "backend":
        return run_backend(plan)
    if "Surface" in plan["tests"]:
        return php("env", "CI_PAGE_FINGERPRINTS=" + ("1" if plan["browser"] == "full" else "0"), *suite_args("Surface", plan["tests"]["Surface"]))
    return 0


class SelectorTests(unittest.TestCase):
    def setUp(self):
        self.available = {
            "Unit": {"ExampleTest"},
            "Feature": set(MONEY + COMPETITION + AUTH + CHAT + ("DeploymentMigrationScheduleTest", "NewTeamTest", "ExampleTest")),
            "Characterization": {"LedgerScenarioTest", "TournamentEngineTest"},
            "Surface": {"StaticSurfaceTest", "ApiContractTest", "RouteMatrixTest", "FeatureMapTest", "NotificationContractTest", "MailAndBroadcastContractTest"},
        }

    def plan(self, *paths, level="targeted", exists=True):
        return select(paths, self.available, level, exists=lambda p: exists)

    def test_docs_only(self):
        p = self.plan("docs/testing/new.md", "README.md")
        self.assertEqual(p["tests"], {})
        self.assertFalse(p["frontend"] or p["quality"] or p["schema"])

    def test_status_job(self):
        p = self.plan("app/Jobs/UpdateCompetitionStatusJob.php")
        self.assertEqual(p["tests"], {"Feature": ["CompetitionStatusJobTest"], "Characterization": ["TournamentEngineTest"]})
        self.assertFalse(p["frontend"] or p["schema"] or p["quality"])

    def test_scheduler(self):
        p = self.plan("app/Console/Kernel.php", "tests/__snapshots__/schedule.json")
        self.assertEqual(p["tests"], {"Feature": ["DeploymentMigrationScheduleTest"]})

    def test_money(self):
        p = self.plan("app/Observers/OrderObserver.php", "tests/__snapshots__/ledger/ticket-wallet.json")
        self.assertEqual(p["tests"]["Characterization"], ["LedgerScenarioTest"])
        self.assertIn("FinancialOwnershipTest", p["tests"]["Feature"])
        self.assertNotIn("Surface", p["tests"])
        self.assertFalse(p["frontend"])

    def test_only_test_file(self):
        p = self.plan("tests/Feature/NewTeamTest.php")
        self.assertEqual(p["tests"], {"Feature": ["NewTeamTest"]})

    def test_team_domain(self):
        p = self.plan("app/Models/Team.php", "tests/Feature/NewTeamTest.php")
        self.assertIn("NewTeamTest", p["tests"]["Feature"])
        self.assertFalse(p["frontend"] or p["schema"])

    def test_missing_or_deleted_test_widens(self):
        self.assertIsNone(self.plan("tests/Feature/DeletedTest.php", exists=False)["tests"]["Feature"])
        self.available["Feature"].remove("CompetitionStatusJobTest")
        self.assertIsNone(self.plan("app/Jobs/UpdateCompetitionStatusJob.php")["tests"]["Feature"])

    def test_asset_only(self):
        p = self.plan("resources/js/app.js")
        self.assertTrue(p["frontend"])
        self.assertEqual(p["tests"], {})
        self.assertFalse(p["audit"] or p["quality"])

    def test_callback_view(self):
        p = self.plan("resources/views/frontend/dashboard/callback.blade.php")
        self.assertTrue(p["blade"])
        self.assertIn("FinancialOwnershipTest", p["tests"]["Feature"])
        self.assertNotIn("Surface", p["tests"])
        self.assertFalse(p["frontend"])

    def test_shared_footer_view(self):
        p = self.plan("resources/views/frontend/layouts/footer.blade.php")
        self.assertTrue(p["blade"])
        self.assertNotIn("Surface", p["tests"])
        self.assertEqual(p["browser"], "smoke")

    def test_route_snapshot(self):
        self.assertEqual(self.plan("tests/__snapshots__/pages.json")["tests"], {})

    def test_migration(self):
        p = self.plan("database/migrations/new.php")
        self.assertTrue(p["schema"])
        self.assertEqual(set(p["tests"]), set(BUSINESS))
        self.assertFalse(p["frontend"])

    def test_shared_or_unknown(self):
        for path in ("app/Models/User.php", "routes/web.php", "config/app.php", "tests/TestCase.php"):
            p = self.plan(path)
            self.assertEqual(set(p["tests"]), set(BUSINESS))
            self.assertTrue(p["schema"])

    def test_ci_changes(self):
        p = self.plan(".github/workflows/ci.yml")
        self.assertTrue(p["quality"] and p["audit"] and p["frontend"])
        self.assertEqual(p["browser"], "smoke")

    def test_modes(self):
        self.assertEqual(requested_level({}, "schedule"), "full")
        self.assertEqual(requested_level({"pull_request": {"title": "Integration [ci full]"}}, "pull_request"), "full")
        self.assertEqual(requested_level({"pull_request": {"title": "Ordinary change"}}, "pull_request"), "targeted")
        self.assertEqual(requested_level({"head_commit": {"message": "[ci journeys]"}}, "push"), "journeys")
        self.assertEqual(requested_level({"head_commit": None}, "push"), "targeted")
        self.assertEqual(requested_level({"inputs": {"level": "targeted"}}, "workflow_dispatch"), "targeted")
        for level in ("quick", "standard", "journeys", "full"):
            p = self.plan(level=level)
            self.assertTrue(p["quality"] and p["frontend"] and p["schema"])
            self.assertEqual("Surface" in p["tests"], level == "full")
            self.assertEqual(p["browser"], {"quick": "none", "standard": "smoke", "journeys": "journeys", "full": "full"}[level])

    def test_browser_changes(self):
        full = self.plan("tests/e2e/crawl.spec.ts")
        self.assertEqual(full["browser"], "full")
        self.assertIn("Surface", full["tests"])
        self.assertIsNone(full["tests"]["Surface"])
        mixed = self.plan(".github/workflows/ci.yml", "tests/e2e/crawl.spec.ts")
        self.assertEqual(mixed["browser"], "full")
        self.assertIsNone(mixed["tests"]["Surface"])
        self.assertEqual(self.plan("tests/e2e/smoke.spec.ts")["browser"], "smoke")
        self.assertEqual(self.plan("resources/js/app.js")["browser"], "smoke")

    def test_union(self):
        p = self.plan("app/Jobs/UpdateCompetitionStatusJob.php", "app/Observers/OrderObserver.php", "resources/js/app.js")
        self.assertEqual(p["tests"]["Characterization"], ["LedgerScenarioTest", "TournamentEngineTest"])
        self.assertTrue(p["frontend"])
        self.assertFalse(p["quality"])

    def test_filter(self):
        args = suite_args("Feature", ["NewTeamTest"])
        self.assertIn("--fail-on-empty-test-suite", args)
        regex = args[-1][1:-1]
        self.assertTrue(re.search(regex, r"Tests\Feature\NewTeamTest::test_create"))
        self.assertFalse(re.search(regex, r"Tests\Feature\OtherNewTeamTest::test_create"))


class BackendExecutionTests(unittest.TestCase):
    def plan(self, suites, schema=False):
        return {"lint": [], "schema": schema, "tests": dict.fromkeys(suites)}

    def test_one_suite_needs_no_dump_or_restore(self):
        with patch(__name__ + ".php", return_value=0) as run, \
                patch(__name__ + ".dump_baseline") as dump, \
                patch(__name__ + ".restore_baseline") as restore:
            self.assertEqual(run_backend(self.plan(["Feature"])), 0)
            self.assertEqual(run.call_count, 2)
            dump.assert_not_called()
            restore.assert_not_called()

    def test_schema_first_and_reset_each_business_suite(self):
        order = []

        def run(*args, **kwargs):
            if args[0] == "php":
                order.append("seed")
            elif args[1] == "tests/Surface/SchemaSnapshotTest.php":
                order.append("schema")
            else:
                order.append(args[2])
            return 0

        def dump(path):
            path.write_bytes(b"test-only baseline")
            order.append("dump")
            return 0

        def restore(path):
            self.assertEqual(path.read_bytes(), b"test-only baseline")
            order.append("restore")
            return 0

        with patch(__name__ + ".php", side_effect=run), \
                patch(__name__ + ".dump_baseline", side_effect=dump), \
                patch(__name__ + ".restore_baseline", side_effect=restore):
            self.assertEqual(run_backend(self.plan(BUSINESS, schema=True)), 0)
        self.assertEqual(order, ["seed", "dump", "schema", "restore", "Unit",
                                 "restore", "Feature", "restore", "Characterization"])

    def test_suite_failure_does_not_skip_later_suites(self):
        def dump(path):
            path.write_bytes(b"test-only baseline")
            return 0

        with patch(__name__ + ".php", side_effect=[0, 1, 0]) as run, \
                patch(__name__ + ".dump_baseline", side_effect=dump), \
                patch(__name__ + ".restore_baseline", return_value=0) as restore:
            self.assertEqual(run_backend(self.plan(["Unit", "Feature"])), 1)
            self.assertEqual(run.call_count, 3)
            restore.assert_called_once()

    def test_reset_failure_stops_contaminated_suite(self):
        def dump(path):
            path.write_bytes(b"test-only baseline")
            return 0

        with patch(__name__ + ".php", return_value=0) as run, \
                patch(__name__ + ".dump_baseline", side_effect=dump), \
                patch(__name__ + ".restore_baseline", return_value=1):
            self.assertEqual(run_backend(self.plan(["Unit", "Feature"])), 1)
            self.assertEqual(run.call_count, 2)

    def test_failed_migration_never_runs_tests(self):
        with patch(__name__ + ".php", return_value=1) as run, \
                patch(__name__ + ".dump_baseline") as dump:
            self.assertEqual(run_backend(self.plan(BUSINESS)), 1)
            run.assert_called_once()
            dump.assert_not_called()


if __name__ == "__main__":
    action = sys.argv[1]
    if action == "self-test":
        unittest.main(argv=[sys.argv[0]], verbosity=2)
    elif action == "plan":
        make_plan()
    elif action in ("backend", "surface"):
        sys.exit(run_selected(action))
    else:
        raise SystemExit("Unknown CI selector action")

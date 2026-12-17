#!/usr/bin/env python3
"""Deterministic, conservative CI test selection. No network or production access."""
import json
import os
from pathlib import Path
import re
import subprocess
import sys
import unittest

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
            self.all("Surface")
            self.audit = True
        if level in ("journeys", "full"):
            self.browser = level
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
        # Dedicated frontend and audit tools do not require a complete PHP regression.
        if p in ("tests/tools/css-impact.mjs", "tests/tools/font-assets.mjs", "tests/tools/font-assets-check.mjs"):
            self.frontend = True
            return
        if p == "tests/tools/dependency-audit.sh":
            self.audit = True
            return
        if p == "public/.htaccess":
            self.frontend = True
            self.pick("Surface", "StaticSurfaceTest", "RouteMatrixTest")
            return
        if p.startswith(".github/") or p.startswith(("tests/tools/", "docker/", "bin/")) or p in ("phpunit.xml", ".env.testing", "docker-compose.test.yml", "docker-compose.e2e.yml", "composer.json", "composer.lock", "phpstan.neon", "phpstan-baseline.neon"):
            self.mode("standard")
            return
        if p.startswith("tests/e2e/"):
            if p.endswith(("package.json", "package-lock.json")):
                self.audit = True
            self.reasons.add("Browser tests deferred to nightly or explicit journeys/full")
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
            if p == "resources/views/frontend/layouts/helmet.blade.php":
                self.frontend = True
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
                self.pick("Surface", "RouteMatrixTest")
                self.reasons.add("Unmapped or shared view: route matrix")
        elif p.startswith(("resources/", "public/assets/", "public/js/", "public/css/")) or p in ("package.json", "package-lock.json", "webpack.mix.js", "webpack.config.js", "postcss.config.js", "tailwind.config.js", "build-assets.cjs", "asset-sources.cjs"):
            self.frontend = True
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
    # PRs always use affected-test selection. Heavy modes require an explicit dispatch.
    return "targeted"


def separate_schema_check(plan, schema_present=True):
    # A full Surface run starts with a fresh schema and already includes this test.
    surface = plan["tests"].get("Surface", [])
    return plan["schema"] and (not schema_present or (surface is not None and "SchemaSnapshotTest" not in surface))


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
        "backend": bool(set(plan["tests"]) & set(BUSINESS) or plan["schema"] or plan["lint"]),
        "surface": "Surface" in plan["tests"] or plan["blade"],
        "schema": separate_schema_check(plan, Path("tests/Surface/SchemaSnapshotTest.php").is_file()),
        **{key: plan[key] for key in ("quality", "frontend", "audit", "browser", "blade")},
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


def run_selected(kind):
    plan = json.loads(os.environ["CI_PLAN"])
    result = 0
    if kind == "backend":
        if plan["lint"]:
            result |= int(php("sh", "-c", 'for f do php -l "$f" || exit 1; done', "sh", *plan["lint"], no_deps=True) != 0)
        for suite in BUSINESS:
            if suite not in plan["tests"]:
                continue
            if php("php", "artisan", "migrate:fresh", "--seed", "--seeder=TestBaselineSeeder", "--force"):
                return 1
            result |= int(php(*suite_args(suite, plan["tests"][suite])) != 0)
    elif "Surface" in plan["tests"]:
        result = php(*suite_args("Surface", plan["tests"]["Surface"]))
    return result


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
        self.assertEqual(p["tests"], {"Feature": ["DeploymentMigrationScheduleTest"], "Surface": ["StaticSurfaceTest"]})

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

    def test_frontend_tools_do_not_expand_to_standard(self):
        for path in ("tests/tools/font-assets.mjs", "tests/tools/css-impact.mjs",
                     "asset-sources.cjs", "build-assets.cjs"):
            p = self.plan(path)
            self.assertTrue(p["frontend"])
            self.assertEqual(p["tests"], {})
            self.assertFalse(p["quality"] or p["audit"] or p["schema"])

    def test_audit_tool_only(self):
        p = self.plan("tests/tools/dependency-audit.sh")
        self.assertTrue(p["audit"])
        self.assertEqual(p["tests"], {})
        self.assertFalse(p["frontend"] or p["quality"])

    def test_font_patch_is_targeted(self):
        p = self.plan("public/.htaccess", "resources/css/font.css",
                      "resources/views/frontend/layouts/helmet.blade.php",
                      "tests/tools/font-assets.mjs", "tests/__snapshots__/assets.json")
        self.assertTrue(p["frontend"] and p["blade"])
        self.assertEqual(set(p["tests"]), {"Surface"})
        self.assertFalse(p["quality"] or p["audit"] or p["schema"])
        self.assertEqual(p["browser"], "none")

    def test_browser_only_is_deferred(self):
        p = self.plan("tests/e2e/journeys/example.spec.ts")
        self.assertEqual(p["tests"], {})
        self.assertEqual(p["browser"], "none")
        self.assertFalse(p["frontend"] or p["quality"] or p["audit"])

    def test_callback_view(self):
        p = self.plan("resources/views/frontend/dashboard/callback.blade.php")
        self.assertTrue(p["blade"])
        self.assertIn("FinancialOwnershipTest", p["tests"]["Feature"])
        self.assertEqual(p["tests"]["Surface"], ["FeatureMapTest"])
        self.assertFalse(p["frontend"])

    def test_route_snapshot(self):
        self.assertEqual(self.plan("tests/__snapshots__/pages.json")["tests"], {"Surface": ["RouteMatrixTest"]})

    def test_migration(self):
        p = self.plan("database/migrations/new.php")
        self.assertTrue(p["schema"])
        self.assertEqual(set(p["tests"]), set(BUSINESS))
        self.assertFalse(p["frontend"])

    def test_shared_or_unknown(self):
        for path in ("app/Models/User.php", "routes/web.php", "config/app.php", "tests/TestCase.php"):
            p = self.plan(path)
            self.assertEqual(set(p["tests"]), set(SUITES))
            self.assertTrue(p["schema"])

    def test_ci_changes(self):
        p = self.plan(".github/workflows/ci.yml")
        self.assertTrue(p["quality"] and p["audit"] and p["frontend"])
        self.assertEqual(p["browser"], "none")

    def test_modes(self):
        self.assertEqual(requested_level({}, "schedule"), "full")
        self.assertEqual(requested_level({"head_commit": {"message": "[ci journeys]"}}, "push"), "targeted")
        self.assertEqual(requested_level({"inputs": {"level": "journeys"}}, "workflow_dispatch"), "journeys")
        self.assertEqual(requested_level({"head_commit": None}, "push"), "targeted")
        self.assertEqual(requested_level({"inputs": {"level": "targeted"}}, "workflow_dispatch"), "targeted")
        for level in ("quick", "standard", "journeys", "full"):
            p = self.plan(level=level)
            self.assertTrue(p["quality"] and p["frontend"] and p["schema"])
            self.assertEqual("Surface" in p["tests"], level != "quick")
            self.assertEqual(p["browser"], level if level in ("journeys", "full") else "none")

    def test_schema_not_run_twice(self):
        self.assertFalse(separate_schema_check(self.plan(level="standard")))
        self.assertTrue(separate_schema_check(self.plan(level="standard"), schema_present=False))
        self.assertTrue(separate_schema_check(self.plan("database/migrations/new.php")))
        self.assertTrue(separate_schema_check(self.plan("tests/__snapshots__/schema.json")))
        self.available["Surface"].add("SchemaSnapshotTest")
        p = self.plan("database/migrations/new.php", "tests/Surface/SchemaSnapshotTest.php")
        self.assertFalse(separate_schema_check(p))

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

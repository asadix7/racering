#!/usr/bin/env python3
"""Read-only, compact GitHub Actions status for the current repository."""
import argparse
import json
import re
import subprocess
import sys
import unittest

REPO = "asadix7/racering"


def compact(run, expected_sha):
    if run.get("headSha") != expected_sha:
        raise ValueError("Run head SHA differs from expected candidate")
    jobs = []
    for job in run["jobs"]:
        steps = [
            {"name": step["name"], "number": step["number"], "conclusion": step.get("conclusion")}
            for step in job.get("steps", [])
            if step.get("conclusion") in ("failure", "cancelled", "timed_out", "action_required")
        ]
        jobs.append({"id": job["databaseId"], "name": job["name"],
                     "status": job["status"], "conclusion": job.get("conclusion"),
                     "failed_steps": steps})
    return {"sha": run["headSha"], "status": run["status"],
            "conclusion": run.get("conclusion"), "url": run["url"], "jobs": jobs}


class Tests(unittest.TestCase):
    def test_projection_and_skipped(self):
        sha = "a" * 40
        result = compact({"headSha": sha, "status": "completed", "conclusion": "failure",
                          "url": "https://github.com/example/run/1",
                          "jobs": [{"databaseId": 2, "name": "backend", "status": "completed",
                                    "conclusion": "failure", "steps": [
                                        {"name": "setup", "number": 1, "conclusion": "success"},
                                        {"name": "test", "number": 2, "conclusion": "failure"}]},
                                   {"databaseId": 3, "name": "browser", "status": "completed",
                                    "conclusion": "skipped"}]}, sha)
        self.assertEqual(result["jobs"][0]["failed_steps"], [
            {"name": "test", "number": 2, "conclusion": "failure"}])
        self.assertEqual(result["jobs"][1]["conclusion"], "skipped")
        self.assertEqual(result["jobs"][1]["failed_steps"], [])

    def test_reject_stale_run(self):
        with self.assertRaises(ValueError):
            compact({"headSha": "a" * 40}, "b" * 40)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("run_id")
    parser.add_argument("--sha", required=True)
    args = parser.parse_args()
    if not re.fullmatch(r"[1-9][0-9]*", args.run_id) or not re.fullmatch(r"[0-9a-f]{40}", args.sha):
        parser.error("Provide a numeric run ID and full lowercase commit SHA")
    try:
        raw = subprocess.check_output(
            ["gh", "run", "view", args.run_id, "--repo", REPO,
             "--json", "headSha,status,conclusion,url,jobs"], text=True)
        result = compact(json.loads(raw), args.sha)
    except (OSError, subprocess.CalledProcessError, ValueError, KeyError) as exc:
        print("Unable to verify CI metadata: " + type(exc).__name__, file=sys.stderr)
        return 2
    print(json.dumps(result, ensure_ascii=True, separators=(",", ":")))
    return 0


if __name__ == "__main__":
    if sys.argv[1:] == ["self-test"]:
        unittest.main(argv=[sys.argv[0]])
    else:
        sys.exit(main())

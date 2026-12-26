#!/usr/bin/env python3
"""Summarize failed JUnit cases without copying stack traces or test values."""
import json
import os
from pathlib import Path
import re
import xml.etree.ElementTree as ET


def collect(directory):
    findings = []
    for report in sorted(directory.glob("junit*.xml")):
        try:
            root = ET.parse(report).getroot()
        except (ET.ParseError, OSError):
            findings.append({"report": report.name, "kind": "unreadable report"})
            continue
        for case in root.iter("testcase"):
            for kind in ("failure", "error"):
                if case.find(kind) is None:
                    continue
                # Only identifiers and source locations; full diagnostics remain in job logs.
                item = {"report": report.name, "kind": kind}
                for key in ("class", "name", "file", "line"):
                    value = case.get(key, "")
                    if value and re.fullmatch(r"[A-Za-z0-9_./\\: -]{1,250}", value):
                        item[key] = value
                findings.append(item)
    return findings


def main():
    directory = Path("build/ci")
    directory.mkdir(parents=True, exist_ok=True)
    findings = collect(directory)
    result = {"sha": os.environ.get("GITHUB_SHA"), "job": os.environ.get("GITHUB_JOB"),
              "run_id": os.environ.get("GITHUB_RUN_ID"), "failure_count": len(findings), "failures": findings}
    (directory / "failure-summary.json").write_text(json.dumps(result, indent=2) + "\n")
    summary = os.environ.get("GITHUB_STEP_SUMMARY")
    if summary:
        with open(summary, "a", encoding="utf-8") as out:
            out.write("\n## JUnit diagnostics\n\n")
            out.write(f"{len(findings)} recorded failures/errors. Missing reports or zero findings do not establish success; inspect failed steps.\n\n")
            out.write("Full identifiers: failure-summary.json in job artifact.\n\n")
            for finding in findings[:20]:
                out.write("- `" + " | ".join(finding.values()) + "`\n")


if __name__ == "__main__":
    main()

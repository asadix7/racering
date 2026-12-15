#!/usr/bin/env python3
"""Report the existing KnownBugs suite without treating its defects as CI crashes.

Assertion failures in this dedicated suite are diagnostic. Only the exact existing
KB-27 missing Checkout model error is recognized as a known runtime defect.
A missing/malformed/inconsistent report, a new runtime error or a contradictory
exit status fails this step. The ordinary regression suites remain strict.
"""
import sys
import xml.etree.ElementTree as ET


def check(path, exit_code):
    root = ET.parse(path).getroot()
    if root.tag not in ("testsuites", "testsuite"):
        raise ValueError("not a JUnit report")
    cases = list(root.iter("testcase"))
    if not cases:
        raise ValueError("no test cases in report")
    # PHPUnit's top-level suite contains aggregate counts; do not sum nested
    # suites, since that counts the same cases more than once.
    aggregate = root if root.tag == "testsuite" else root.find("testsuite")
    if aggregate is None or int(aggregate.attrib["tests"]) != len(cases):
        raise ValueError("inconsistent JUnit test count")
    failures = sum(case.find("failure") is not None for case in cases)
    errors = [case for case in cases if case.find("error") is not None]
    skipped = sum(case.find("skipped") is not None for case in cases)
    for field, count in (("failures", failures), ("errors", len(errors)), ("skipped", skipped)):
        if int(aggregate.attrib[field]) != count:
            raise ValueError("inconsistent JUnit " + field)
    if skipped:
        raise ValueError("KnownBugs contains skipped tests; investigate before accepting the report")
    for case in errors:
        name = case.get("name", "")
        cls = case.get("class", "") or case.get("classname", "")
        error = case.find("error")
        message = (error.get("message", "") + " " + "".join(error.itertext()))
        if not (cls == r"Tests\KnownBugs\ApplicationKnownBugsTest"
                and name == "test_kb27_the_checkouts_relation_resolves"
                and r'Class "App\Models\Checkout" not found' in message):
            raise ValueError("unexpected runtime error in " + cls + "::" + name)
    expected_exit = 2 if errors else 1 if failures else 0
    if exit_code != expected_exit:
        raise ValueError(f"PHPUnit exit {exit_code} does not match report ({expected_exit})")
    passed = len(cases) - failures - len(errors) - skipped
    print(f"KnownBugs: {len(cases)} tests; {passed} passed; {failures} assertion failures; {len(errors)} known runtime errors.")
    if failures or errors:
        print("::warning::Known defects remain; review junit-knownbugs.xml")


if __name__ == "__main__":
    try:
        if len(sys.argv) != 3:
            raise ValueError("usage: ci-known-bugs.py JUNIT_XML EXIT_CODE")
        check(sys.argv[1], int(sys.argv[2]))
    except (OSError, ET.ParseError, KeyError, ValueError) as exc:
        print(f"::error::KnownBugs report invalid: {exc}", file=sys.stderr)
        sys.exit(1)

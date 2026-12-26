#!/usr/bin/env python3
"""Check or sync project-owned agent skills without booting Laravel."""
import argparse
import json
from pathlib import Path
import shutil
import sys
import tomllib

ROOT = Path(__file__).resolve().parents[2]


def check(root):
    errors = []
    agents = root / "AGENTS.md"
    content = agents.read_text(encoding="utf-8")
    if len(content.encode("utf-8")) > 5000 or "<laravel-boost-guidelines>" in content:
        errors.append("AGENTS.md exceeds the 5 KB budget or contains generated guidelines")
    boost = json.loads((root / "boost.json").read_text())
    if set(boost["agents"]) != {"codex", "opencode"} or boost["guidelines"] is not False or boost["mcp"] is not True:
        errors.append("Boost agent, guideline or MCP policy changed")
    for path in ("CLAUDE.md", ".claude", ".mcp.json"):
        if (root / path).exists():
            errors.append("Unused agent configuration exists: " + path)
    for source in sorted((root / ".ai/skills").rglob("*")):
        if source.is_file():
            target = root / ".agents/skills" / source.relative_to(root / ".ai/skills")
            if not target.is_file() or source.read_bytes() != target.read_bytes():
                errors.append("Skill differs: " + str(target.relative_to(root)))
    for name in ("impact-check", "figma-pixel-perfect", "laravel-development", "github-workflow", "code-review", "laravel-best-practices", "testing-best-practices", "socialite-development", "infer-conventions"):
        if not (root / ".agents/skills" / name / "SKILL.md").is_file():
            errors.append("Missing skill: " + name)
    for directory in (".ai", ".agents/skills"):
        for path in (root / directory).rglob("*.md"):
            if ".claude/" in path.read_text(encoding="utf-8") or "CLAUDE.md" in path.read_text(encoding="utf-8"):
                errors.append("Legacy agent reference: " + str(path.relative_to(root)))
    oc = json.loads((root / "opencode.json").read_text())
    server = oc["mcp"]["servers"]["laravel-boost"]
    if server.get("type") != "local" or server.get("command") != ["php", "artisan", "boost:mcp"] or server.get("environment", {}).get("APP_ENV") != "local" or "enabled" in server:
        errors.append("OpenCode Boost configuration changed")
    codex = tomllib.loads((root / ".codex/config.toml").read_text())["mcp_servers"]["laravel-boost"]
    if codex.get("command") != "php" or codex.get("args") != ["artisan", "boost:mcp"] or codex.get("env", {}).get("APP_ENV") != "local":
        errors.append("Codex Boost configuration changed")
    print(f"AGENTS.md: {len(content.encode('utf-8'))} UTF-8 bytes")
    for error in errors:
        print("ERROR: " + error, file=sys.stderr)
    return int(bool(errors))


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("action", choices=["check", "sync"])
    args = parser.parse_args()
    if args.action == "sync":
        shutil.copytree(ROOT / ".ai/skills", ROOT / ".agents/skills", dirs_exist_ok=True)
    return check(ROOT)


if __name__ == "__main__":
    sys.exit(main())

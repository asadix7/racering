#!/usr/bin/env bash
# Build deploy zips for ParsPack shared hosting.
#   deploy/atorit.zip       -> extract into  ~/atorit       (app code, everything except public/)
#   deploy/public_html.zip  -> extract into  ~/public_html  (contents of public/)
#
# Usage: package.sh [--full] [BASE_REF]
#   default: only uncommitted changes (modified/staged + untracked) vs HEAD
#   BASE_REF: e.g. `deployed` to include everything committed since that tag
#   --full : every tracked + untracked (non-ignored) file
set -euo pipefail

ROOT="$(git rev-parse --show-toplevel)"
cd "$ROOT"

FULL=0
if [[ "${1:-}" == "--full" ]]; then FULL=1; shift; fi
BASE="${1:-HEAD}"

OUT="$ROOT/deploy"
rm -rf "$OUT" && mkdir -p "$OUT"
LIST="$OUT/files.txt"

if [[ $FULL -eq 1 ]]; then
  git ls-files --cached --others --exclude-standard > "$LIST"
else
  if ! git rev-parse -q --verify "$BASE" >/dev/null; then
    echo "Base ref '$BASE' not found. Run with --full, or tag the live commit: git tag deployed <sha>" >&2
    exit 1
  fi
  {
    # committed + uncommitted content changes vs base (numstat skips mode-only changes, which show 0/0)
    git diff --no-renames --numstat --diff-filter=ACMR "$BASE" | awk -F'\t' '!($1=="0" && $2=="0") {print $3}'
    git ls-files --others --exclude-standard             # untracked
  } | sort -u > "$LIST"
fi

# Never ship these. public/index.php on the server is patched to point at ../atorit.
grep -Ev '^(\.env|\.env\..*|storage/logs/|storage/framework/(cache|sessions|views)/|storage/app/private/chats/|\.claude/|\.agents/|\.gemini/|\.config/|\.idea/|deploy/|node_modules/|tests/|atorit\.zip$|guide\.txt$|styles\.css$|liara\.json$|Procfile$|public/index\.php$|public/uploads/)' "$LIST" \
  | while read -r f; do [[ -f "$f" ]] && echo "$f"; done > "$LIST.tmp" || true
mv "$LIST.tmp" "$LIST"

grep -v '^public/' "$LIST" > "$OUT/app.txt" || true
grep '^public/' "$LIST" | sed 's#^public/##' > "$OUT/public.txt" || true

# Laravel's mix() reads public_path() = ~/atorit/public, not ~/public_html, so the manifest
# (asset ?id= cache-busting hashes) must ship to both places or pages keep linking the old CSS/JS.
grep -qx 'public/mix-manifest.json' "$LIST" && echo 'public/mix-manifest.json' >> "$OUT/app.txt"

[[ -s "$OUT/app.txt" ]] && zip -q "$OUT/atorit.zip" -@ < "$OUT/app.txt"
[[ -s "$OUT/public.txt" ]] && (cd public && zip -q "$OUT/public_html.zip" -@ < "$OUT/public.txt")

echo "App files:    $(wc -l < "$OUT/app.txt" | tr -d ' ')  -> ${OUT}/atorit.zip"
echo "Public files: $(wc -l < "$OUT/public.txt" | tr -d ' ')  -> ${OUT}/public_html.zip"
grep -qE '^(composer\.(json|lock))$' "$OUT/app.txt" && echo "NOTE: composer files changed — vendor/ on server may need updating."
grep -q '^database/migrations/' "$OUT/app.txt" && echo "NOTE: new/changed migrations — run them on the server."
exit 0

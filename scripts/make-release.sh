#!/bin/bash
# Builds talentfreelancer-release.zip – the files to upload to public_html.
# Excludes local-only files (config.local.php, run-local.sh, router.php, user uploads, macOS junk).
set -e
cd "$(dirname "$0")/.."
OUT="${1:-$HOME/Desktop/talentfreelancer-release.zip}"
rm -f "$OUT"
zip -rq "$OUT" . \
  -x "config.local.php" "run-local.sh" "router.php" "create-admin.php.bak" "*.DS_Store" "._*" ".git/*" "scripts/*" \
  -x "uploads/avatars/*_*" "uploads/logos/*_*" "uploads/gigs/*_*" "uploads/portfolio/*_*" "uploads/resumes/*.pdf"
echo "Release created: $OUT ($(du -h "$OUT" | cut -f1))"

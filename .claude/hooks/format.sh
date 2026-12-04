#!/usr/bin/env bash
# PostToolUse hook: format the file that was just written. Never blocks.
set -uo pipefail

file="$(jq -r '.tool_input.file_path // empty')"
[ -n "$file" ] && [ -f "$file" ] || exit 0

cd "${CLAUDE_PROJECT_DIR:-$(git rev-parse --show-toplevel)}" || exit 0

case "$file" in
    *.php)
        [ -x vendor/bin/pint ] && vendor/bin/pint --quiet "$file"
        ;;
    *.swift)
        command -v swift >/dev/null 2>&1 && swift format format --in-place "$file"
        ;;
esac

exit 0

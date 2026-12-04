#!/usr/bin/env bash
# Stop hook: a turn cannot end while the checks fail on changed files.
# Nothing changed: nothing to check. Otherwise "make check" must pass.
set -uo pipefail

input="$(cat 2>/dev/null || true)"

cd "${CLAUDE_PROJECT_DIR:-$(git rev-parse --show-toplevel)}" || exit 0

if [ -z "$(git status --porcelain)" ]; then
    exit 0
fi

output="$(make check 2>&1)"
status=$?

if [ "$status" -ne 0 ] && echo "$input" | grep -q '"stop_hook_active": *true'; then
    # Already blocked once for this turn: say it, do not loop (for example vendor/ missing in a worktree).
    echo "make check still fails; the turn ends anyway. Fix it before committing." >&2
    exit 0
fi

if [ "$status" -ne 0 ]; then
    {
        echo "make check fails: fix it before ending the turn. End of the output:"
        # Without colours and without the progress lines made of dots.
        echo "$output" | sed -E 's/\x1b\[[0-9;]*m//g' | grep -vE '^[[:space:].s]*$' | tail -n 40
    } >&2
    exit 2
fi

exit 0

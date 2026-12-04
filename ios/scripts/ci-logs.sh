#!/usr/bin/env bash
# Prints the end of the log of a CI job of the current commit.
#   ios/scripts/ci-logs.sh "iOS — cœur" [number of lines, 150 by default]
set -euo pipefail

name="${1:?Give (part of) the name of the job}"
lines="${2:-150}"
sha="$(git rev-parse HEAD)"
repository="$(git remote get-url origin | sed -E 's#\.git$##; s#^[^@/]+@[^:]+:#/#' | awk -F/ '{print $(NF-1)"/"$NF}')"

job="$(gh api "repos/${repository}/commits/${sha}/check-runs?per_page=100" \
    --jq "[.check_runs[] | select(.name | contains(\"${name}\"))] | max_by(.id) | .id")"

if [ -z "$job" ] || [ "$job" = "null" ]; then
    echo "No job named \"${name}\" for commit ${sha:0:7}." >&2
    exit 1
fi

gh api "repos/${repository}/actions/jobs/${job}/logs" | sed -E 's/^[0-9T:.-]+Z //' | tail -n "$lines"

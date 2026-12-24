#!/usr/bin/env bash
# Smoke test for a running TaskTrack instance.
# Creates one test task, checks search / filter / edit / delete, then removes it.
# Usage: bash scripts/smoke-test.sh [base_url]   (default: http://localhost:8080)

set -euo pipefail

BASE_URL="${1:-http://localhost:8080}"
JAR="$(mktemp)"
TITLE="Smoke test task $(date +%s)"
TITLE_URL="${TITLE// /+}"
FAILED=0

trap 'rm -f "$JAR"' EXIT

pass() { echo "  PASS  $1"; }
fail() { echo "  FAIL  $1"; FAILED=1; }

# Print the HTTP status code of a request (keeps the session cookie)
status() { curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" "$@"; }

expect() { # expect <description> <expected> <actual>
    if [ "$2" = "$3" ]; then pass "$1 ($3)"; else fail "$1 (expected $2, got $3)"; fi
}

echo "Testing $BASE_URL"

expect "health endpoint" 200 "$(status "$BASE_URL/health.php")"
expect "dashboard loads" 200 "$(status "$BASE_URL/")"
expect "add task without CSRF token is rejected" 403 \
    "$(status -d "title=hack" "$BASE_URL/add_task.php")"

TOKEN="$(curl -s -b "$JAR" -c "$JAR" "$BASE_URL/add_task.php" \
    | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//; s/"$//' || true)"
[ -n "$TOKEN" ] && pass "CSRF token found in form" || fail "CSRF token found in form"

expect "add task" 302 "$(status -d "csrf_token=$TOKEN&title=$TITLE_URL&priority=High&status=Pending" "$BASE_URL/add_task.php")"

SEARCH_PAGE="$(curl -s "$BASE_URL/?search=$TITLE_URL")"
TASK_ID="$(echo "$SEARCH_PAGE" | grep -o 'edit_task.php?id=[0-9]*' | head -1 | cut -d= -f2 || true)"
[ -n "$TASK_ID" ] && pass "search finds the new task (id $TASK_ID)" || fail "search finds the new task"

if curl -s "$BASE_URL/?status=Completed&search=$TITLE_URL" | grep -q "edit_task.php?id="; then
    fail "status filter hides a Pending task from Completed"
else
    pass "status filter hides a Pending task from Completed"
fi

if [ -n "$TASK_ID" ]; then
    expect "edit task" 302 "$(status -d "csrf_token=$TOKEN&id=$TASK_ID&title=$TITLE_URL&priority=Low&status=Completed" "$BASE_URL/edit_task.php")"

    curl -s "$BASE_URL/?status=Completed&search=$TITLE_URL" | grep -q "edit_task.php?id=" \
        && pass "edited task appears under Completed" || fail "edited task appears under Completed"

    expect "delete task without CSRF token is rejected" 403 "$(status -d "id=$TASK_ID" "$BASE_URL/delete_task.php")"
    expect "delete task" 302 "$(status -d "csrf_token=$TOKEN&id=$TASK_ID" "$BASE_URL/delete_task.php")"

    curl -s "$BASE_URL/?search=$TITLE_URL" | grep -q "edit_task.php?id=" \
        && fail "deleted task is gone" || pass "deleted task is gone"
fi

if [ "$FAILED" -ne 0 ]; then
    echo "Smoke test FAILED"
    exit 1
fi

echo "All smoke tests passed"

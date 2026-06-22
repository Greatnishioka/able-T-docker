#!/usr/bin/env bash
set -euo pipefail

schema="${SCHEMATHESIS_SCHEMA:-storage/api-docs/api-docs.json}"
base_url="${SCHEMATHESIS_BASE_URL:-http://127.0.0.1:8000}"
schemathesis_bin="${SCHEMATHESIS_BIN:-.venv/bin/schemathesis}"
contract_email="${CONTRACT_TEST_EMAIL:-contract-user@example.com}"
contract_password="${CONTRACT_TEST_PASSWORD:-password}"

if [ ! -x "$schemathesis_bin" ]; then
    echo "Schemathesis is not installed. Run: python3 -m venv .venv && .venv/bin/pip install -r requirements-ci.txt" >&2
    exit 1
fi

php artisan l5-swagger:generate

echo "Running unauthenticated contract fuzzing..."
"$schemathesis_bin" run "$schema" \
    --url "$base_url" \
    --header 'Accept: application/json' \
    --exclude-operation-id register \
    --exclude-operation-id login \
    --phases fuzzing \
    --checks all

echo "Preparing authenticated contract fuzzing..."
php scripts/prepare-contract-test-user.php

cookie_jar="$(mktemp)"
trap 'rm -f "$cookie_jar"' EXIT

curl -fsS \
    -c "$cookie_jar" \
    -H 'Accept: application/json' \
    -H 'Content-Type: application/json' \
    -d "{\"email\":\"$contract_email\",\"password\":\"$contract_password\"}" \
    "$base_url/api/login" > /dev/null

cookie_header="$(awk 'BEGIN { separator = "" } ($0 ~ /^#HttpOnly_/ || $0 !~ /^#/) && NF >= 7 { printf "%s%s=%s", separator, $6, $7; separator = "; " }' "$cookie_jar")"

if [ -z "$cookie_header" ]; then
    echo "Login did not return a session cookie for authenticated contract fuzzing." >&2
    exit 1
fi

echo "Running authenticated contract fuzzing..."
"$schemathesis_bin" run "$schema" \
    --url "$base_url" \
    --header 'Accept: application/json' \
    --header "Cookie: $cookie_header" \
    --exclude-operation-id register \
    --exclude-operation-id login \
    --exclude-operation-id logout \
    --exclude-operation-id storeCustomTableMember \
    --exclude-operation-id updateCustomTableMember \
    --exclude-operation-id storeDashboardMember \
    --exclude-operation-id updateDashboardMember \
    --exclude-operation-id verifyEmail \
    --phases fuzzing \
    --checks all

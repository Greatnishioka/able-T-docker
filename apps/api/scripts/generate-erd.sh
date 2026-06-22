#!/usr/bin/env bash
set -euo pipefail

db_path="${ERD_DB_PATH:-database/schema.sqlite}"
output_path="${ERD_OUTPUT:-storage/schema/erd.svg}"
eralchemy_bin="${ERALCHEMY_BIN:-.venv/bin/eralchemy2}"

if [ ! -x "$eralchemy_bin" ]; then
    echo "ERAlchemy2 is not installed. Run: python3 -m venv .venv && .venv/bin/pip install -r requirements-dev.txt" >&2
    exit 1
fi

mkdir -p "$(dirname "$db_path")" "$(dirname "$output_path")"
: > "$db_path"

DB_CONNECTION=sqlite DB_DATABASE="$db_path" php artisan migrate:fresh --force
"$eralchemy_bin" -i "sqlite:///$db_path" -o "$output_path"

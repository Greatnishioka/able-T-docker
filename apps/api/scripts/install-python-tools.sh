#!/usr/bin/env bash
set -euo pipefail

python3 -m venv .venv

# macOS で構築したため、Windows で ER 図の生成を行う場合は個別のインストール方法を調べて実行してください。
if command -v brew >/dev/null 2>&1 && brew --prefix graphviz >/dev/null 2>&1; then
    graphviz_prefix="$(brew --prefix graphviz)"
    CFLAGS="-I${graphviz_prefix}/include" \
        LDFLAGS="-L${graphviz_prefix}/lib" \
        .venv/bin/pip install -r requirements-dev.txt
else
    .venv/bin/pip install -r requirements-dev.txt
fi

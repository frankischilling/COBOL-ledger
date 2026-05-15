#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

mkdir -p "$ROOT/bin" "$ROOT/runtime/input" "$ROOT/runtime/reports" "$ROOT/runtime/work"
rm -f "$ROOT/bin/wholesale-batch"
find "$ROOT/runtime/input" "$ROOT/runtime/reports" "$ROOT/runtime/work" \
  -type f ! -name '.gitkeep' -delete
touch "$ROOT/runtime/input/.gitkeep" "$ROOT/runtime/reports/.gitkeep" "$ROOT/runtime/work/.gitkeep"

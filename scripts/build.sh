#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

mkdir -p "$ROOT/bin" "$ROOT/runtime/input" "$ROOT/runtime/reports" "$ROOT/runtime/work"

cobc -x -Wall \
  -I "$ROOT/src/copybooks" \
  -o "$ROOT/bin/wholesale-batch" \
  "$ROOT/src/cobol/wholesale_batch.cob"

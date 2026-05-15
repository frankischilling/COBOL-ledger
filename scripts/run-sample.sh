#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
FORMAT="${1:-csv}"

case "${FORMAT,,}" in
  csv)
    INPUT="runtime/input/orders-sample.csv"
    CONTROL_FORMAT="CSV"
    cp "$ROOT/samples/orders.csv" "$ROOT/$INPUT"
    ;;
  fixed | fixed-width)
    INPUT="runtime/input/orders-sample-fixed.txt"
    CONTROL_FORMAT="FIXED"
    cp "$ROOT/samples/orders-fixed.txt" "$ROOT/$INPUT"
    ;;
  *)
    echo "usage: scripts/run-sample.sh [csv|fixed]" >&2
    exit 2
    ;;
esac

"$ROOT/scripts/build.sh"
mkdir -p "$ROOT/runtime/input" "$ROOT/runtime/reports" "$ROOT/runtime/work"
if [[ ! -f "$ROOT/runtime/work/inventory-current.csv" ]]; then
  cp "$ROOT/data/seed/inventory.csv" "$ROOT/runtime/work/inventory-current.csv"
fi

RUN_ID="sample-${CONTROL_FORMAT,,}-$(date +%Y%m%d%H%M%S)"
printf '%s\n%s\n%s\n' "$INPUT" "$CONTROL_FORMAT" "$RUN_ID" > "$ROOT/runtime/work/batch-control.txt"

cd "$ROOT"
"$ROOT/bin/wholesale-batch"
ls -1 "$ROOT"/runtime/reports/*"$RUN_ID"*

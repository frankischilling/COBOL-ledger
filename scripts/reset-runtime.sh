#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

mkdir -p "$ROOT/runtime/input" "$ROOT/runtime/reports" "$ROOT/runtime/work"
find "$ROOT/runtime/input" "$ROOT/runtime/reports" -type f -delete
rm -f "$ROOT/runtime/work/batch-control.txt"
cp "$ROOT/data/seed/inventory.csv" "$ROOT/runtime/work/inventory-current.csv"

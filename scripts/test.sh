#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

"$ROOT/scripts/build.sh"

"$ROOT/scripts/reset-runtime.sh"
cp "$ROOT/samples/orders.csv" "$ROOT/runtime/input/test-csv.csv"
printf '%s\n%s\n%s\n' "runtime/input/test-csv.csv" "CSV" "test-csv" > "$ROOT/runtime/work/batch-control.txt"
(cd "$ROOT" && "$ROOT/bin/wholesale-batch")
grep -q 'TOTAL_ORDERS|6' "$ROOT/runtime/reports/summary-test-csv.txt"
grep -q 'ACCEPTED|3' "$ROOT/runtime/reports/summary-test-csv.txt"
grep -q 'REJECTED|3' "$ROOT/runtime/reports/summary-test-csv.txt"
grep -q 'ACCEPTED_REVENUE|$2,724.50' "$ROOT/runtime/reports/summary-test-csv.txt"
grep -q 'ACCOUNT_NOT_ACTIVE' "$ROOT/runtime/reports/exceptions-test-csv.txt"
grep -q 'INSUFFICIENT_INVENTORY' "$ROOT/runtime/reports/exceptions-test-csv.txt"
grep -q 'SKU1001,270' "$ROOT/runtime/reports/inventory-test-csv.csv"

"$ROOT/scripts/reset-runtime.sh"
cp "$ROOT/samples/orders-fixed.txt" "$ROOT/runtime/input/test-fixed.txt"
printf '%s\n%s\n%s\n' "runtime/input/test-fixed.txt" "FIXED" "test-fixed" > "$ROOT/runtime/work/batch-control.txt"
(cd "$ROOT" && "$ROOT/bin/wholesale-batch")
grep -q 'TOTAL_ORDERS|6' "$ROOT/runtime/reports/summary-test-fixed.txt"
grep -q 'ACCEPTED|3' "$ROOT/runtime/reports/summary-test-fixed.txt"
grep -q 'REJECTED|3' "$ROOT/runtime/reports/summary-test-fixed.txt"
grep -q 'ACCEPTED_REVENUE|$2,724.50' "$ROOT/runtime/reports/summary-test-fixed.txt"
grep -q 'UNKNOWN_SKU' "$ROOT/runtime/reports/exceptions-test-fixed.txt"

echo "All tests passed"

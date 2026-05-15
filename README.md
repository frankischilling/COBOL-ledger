# COBOL Wholesale Ledger

COBOL Wholesale Ledger is a small batch processing demo for wholesale orders.
A PHP web console creates order files, drops them into `runtime/input`, runs a
GnuCOBOL nightly batch job, and shows the reports written to `runtime/reports`.

The project is file based. There is no database.

## What It Does

- Reads CSV and fixed-width order files.
- Validates customer account status.
- Checks available inventory.
- Applies wholesale quantity pricing tiers.
- Writes invoices, pick lists, exception reports, an audit trail, and a run summary.
- Updates the working inventory file after accepted orders.

## Requirements

- GnuCOBOL with `cobc`
- PHP CLI
- Bash
- Make

## Quick Start

Run the automated check:

```sh
make test
```

Start the PHP web console:

```sh
make serve
```

Open this URL:

```text
http://127.0.0.1:8000
```

## Web Console

The web console lets you:

- Generate sample CSV or fixed-width order files.
- Paste custom order data.
- Run the COBOL batch job.
- View reports in the browser.
- Reset the runtime folders and inventory.

## Command Line

Build the COBOL program:

```sh
make build
```

Run the CSV sample:

```sh
make sample-csv
```

Run the fixed-width sample:

```sh
make sample-fixed
```

Reset runtime files:

```sh
make reset
```

Remove generated runtime files and the compiled COBOL binary:

```sh
make clean
```

## Project Layout

```text
bin/                 compiled COBOL binary
data/seed/           customer, product, pricing, and starting inventory files
public/              PHP web entrypoint and CSS
runtime/input/       order files waiting for batch processing
runtime/reports/     generated reports
runtime/work/        control file and current inventory
samples/             sample order files
scripts/             build, reset, run, and test scripts
src/cobol/           COBOL batch program
src/copybooks/       COBOL copybooks
src/php/             PHP app code
```

## Batch Flow

1. PHP or a script writes an order file to `runtime/input`.
2. The wrapper writes `runtime/work/batch-control.txt`.
3. `bin/wholesale-batch` loads seed data and current inventory.
4. COBOL reads the order file.
5. Accepted orders reduce inventory and appear in invoices and pick lists.
6. Rejected orders appear in the exception report.
7. Every processed order line appears in the audit trail.

## Control File

The control file has three lines:

```text
runtime/input/orders.csv
CSV
run-20260515-145300
```

Line 1 is the input file path from the project root.
Line 2 is `CSV` or `FIXED`.
Line 3 is the run id used in report file names.

## CSV Input

CSV order rows use this shape:

```text
order_id,customer_id,sku,quantity,order_date
```

Example:

```text
ORD0000001,CUST0001,SKU1001,50,2026-05-15
```

A header row is allowed when the first field is `order_id`.

## Fixed-Width Input

Fixed-width order rows use these columns:

```text
1-10   order id
11-18  customer id
19-26  sku
27-31  quantity
32-41  order date
```

Example:

```text
ORD0000001CUST0001SKU1001 000502026-05-15
```

## Reports

Each batch run writes these files:

```text
invoices-<run>.txt
pick-lists-<run>.txt
exceptions-<run>.txt
audit-<run>.txt
summary-<run>.txt
inventory-<run>.csv
```

Business exceptions do not fail the batch. The COBOL program exits with a
nonzero status only for system errors, such as missing files or report write
failures.

## Seed Data

Seed files live in `data/seed`:

- `customers.csv`
- `products.csv`
- `inventory.csv`
- `pricing.csv`

`runtime/work/inventory-current.csv` is the mutable working inventory file. Use
`make reset` to restore it from `data/seed/inventory.csv`.

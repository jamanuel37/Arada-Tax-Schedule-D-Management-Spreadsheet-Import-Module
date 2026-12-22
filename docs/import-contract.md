# Spreadsheet import contract

## File requirements

- CSV (UTF-8, comma separated, quoted text supported), XLSX, XLS or ODS.
- No greater than 10 MiB; exactly one worksheet for workbooks.
- First physical row must be the header, columns can be reordered.
- Exactly seven columns: reference, recipient_tin, recipient_name, payment_date, gross_amount, withheld_amount, currency.
- Header labels are trimmed, converted to lowercase, and spaces/hyphens converted to underscores. A UTF-8 BOM at CSV start is tolerated. Missing, unknown or repeated headers are rejected.
- Up to 5,000 physical data rows, including blank rows; completely blank rows are skipped. Nonblank rows must have all required fields.
- Enter reference, TIN, name, payment date and currency as text cells. In spreadsheet apps choose text type *before* entry to preserve leading zeros. Use YYYY-MM-DD text dates, not Excel date serials.
- Decimal amounts may be plain decimal strings or numeric workbook cells whose literal decimal representation passes validation. No separators, currency symbols, negative values, exponent notation or more than two fractional digits.
- No formulas/formula-like leading characters; no macros or extra worksheets. XLSX/ODS have an expanded ZIP size budget (100 MiB) and maximum 1,000 entries. The parser is not an antivirus.
- Workbook reader metadata can count formatted empty rows or columns. Use a clean template rather than carrying a spreadsheet's entire formatted grid.

## Processing guarantees

A random filename is placed on a dedicated private local disk. Header and row validation happen before insert; errors identify row and reason, capped at 40 plus an overflow notice. Duplicate references within a file and against the current customer (including archived records) are rejected. If validation passes, all rows are inserted inside a single DB transaction. A unique constraint guards concurrent duplicate insertions. Temporary files are deleted in a finally block; a host crash may leave files and needs scheduled cleanup with operational review.

Example:
```csv
reference,recipient_tin,recipient_name,payment_date,gross_amount,withheld_amount,currency
DEMO-D-001,0012345678,Synthetic Recipient A,2026-01-15,1250.00,125.00,ETB
```

## Provided fixtures

| File | Expected result (not executed here) |
|---|---|
| schedule-d-template.csv / .xlsx | blank header |
| schedule-d-valid.csv / .xlsx | four records, leading zeros preserved |
| schedule-d-invalid.csv / .xlsx | invalid amounts, TIN, impossible date and invalid currency; reject entirely |
| schedule-d-formula.xlsx | reject formula |
| schedule-d-multiple-sheets.xlsx | reject multiple sheets |

Only validated, synthetic data belongs in the demo. Repeated uploads of the same records are rejected rather than updated. Import preview, per-row correction UI, asynchronous jobs, deduplicating by business keys besides reference, and export are future enhancements.

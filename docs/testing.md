# Testing and verification

## Completed static checks

- Source archive inspected for Schedule D location, placeholder schema and missing methods.
- PHP source, route names, model/migration fields, fixtures, configuration syntax (JSON/XML) and integration manifest inspected using `scripts/check_static.py`.
- CSV/XLSX fixture parity verified, including leading zero IDs, valid arithmetic, intentionally invalid data, formula cell, and multiple worksheets.
- Static interface previews reviewed for layout and label consistency. They illustrate the Blade interface and are not runtime screenshots.
- Deliverable checked to exclude the original archive, secrets, database, vendor directories and personal screenshots.

Actual results: [static-check-results.txt](static-check-results.txt). To reproduce the static package checks, use Python 3 with openpyxl installed and run `python scripts/check_static.py`.

## PHPUnit suite (defined, not executed)

22 test methods are included. Expected outcomes below are **not** test execution results.

| Area | Scenario / expected behavior | Location |
|---|---|---|
| Authentication | Guest redirected; inactive, unverified, pending and unprivileged users rejected | ScheduleDTest |
| CRUD | Create, show, search, edit, update, archive; archived references reserved | ScheduleDTest |
| Validation | Reject missing reference, invalid TIN/date/currency/precision, zero gross and excessive withholding | ScheduleDTest |
| Ownership | Ignore submitted customer_id/created_by; duplicate references scoped to customer | ScheduleDTest |
| Tenant isolation | Other-customer record not visible; show/edit/update/archive return 404 | ScheduleDTest |
| Role isolation | Viewer may read but cannot create, edit, archive or import | ScheduleDTest |
| Valid CSV | Four fixture records persist; ID leading zeros and amount conversion preserved | ScheduleDTest |
| Valid XLSX | Four records persist; text TIN preserved | ScheduleDTest |
| Invalid CSV/XLSX | Entire batch rejected; CSV reports physical row; no persisted records | ScheduleDTest |
| Headers | Duplicate/missing headers rejected; reordered valid input accepted | ScheduleDTest |
| Duplicates | Repeated reference in file or existing DB rejects entire batch | ScheduleDTest |
| File rules | Missing/unsupported/oversize, empty and formula-like input rejected | ScheduleDTest |
| Workbook rules | Formula cell and multiple sheets rejected | ScheduleDTest |
| Row limit | 5,001 data rows rejected | ScheduleDTest |
| Response protection | No-store and frame denial header | ScheduleDTest |
| Unit tests | Exact minor-unit conversion and canonicalization | ScheduleDFieldsTest |
| SMTP safety | Array mailer accepted; SMTP without explicit --send rejected | MailCheckTest |

Run `php artisan test` in the configured local project. The CI workflow targets PHP 8.3/8.4 and runs Composer audit and PHP lint before PHPUnit.

## Additional manual validation checklist

1. Reproduce clean application setup from README using a new SQLite database, then optionally MySQL.
2. Verify authenticated form rendering, links and CSRF behavior in a real browser at desktop and mobile widths.
3. Smoke-test XLS and ODS using the seven-field contract; automated fixtures currently cover CSV and XLSX only.
4. Exercise exactly 1,000, 1,001 and 5,000 rows to verify workbook chunk boundaries and performance; test the 10 MiB and ZIP expansion limits on the actual runtime.
5. Verify true concurrent duplicate requests and transaction rollback on the chosen DB driver.
6. Check error handling for corrupt/unsupported workbooks, private file cleanup after failures, and safe error logs.
7. Confirm same-customer viewer access and cross-customer denial, including direct URL manipulation.
8. Verify SMTP only with approved credentials and authorized test recipient, then check actual inbox delivery.
9. Capture real application screenshots using synthetic records for GitHub README; replace static mockups and keep an honest test report.
10. Audit dependencies and original code ownership before publication.

## Runtime verification

The following verification steps remain pending: Composer dependency resolution and audit, PHP lint, PHPUnit execution, migrations, route resolution, live browser testing, SMTP delivery, XLS/ODS runtime checks and integration testing. Complete these steps before deploying the module.

# Requirements and business rules

## Requirements background

| Source | Requirement context | Scope or limitation |
|---|---|---|
| Original sidebar at resources/views/layouts/sidebar.blade.php | Menu label "SCHED D-DIVIDENDS", route scheduleD.index | Confirms dividend domain only |
| Original ScheduleDController.php | Upload validation accepted XLSX/XLS/CSV/ODS, 10 MB; original code stored files publicly | No resource CRUD methods; no upload route located |
| Original ScheduleDImport.php | ToModel with 1,000-row chunk reading; placeholder mapping | No actual tax columns |
| Original ScheduleD.php and migration 2024_11_18_124027 | Model placeholders; migration created singular schedule_d with id/timestamps only | No usable schema; model/migration mismatch |
| Original customers and user models | Customer IDs, active/inactive user and active/pending customer concept, Spatie permissions | Specific Schedule D rights were not established |
| Original PDF, "Implementation of Schedule D CRUD and Excel Import in the Arada Tax Project", pp. 1–5 | VAT was reference implementation; report describes CRUD, import, manual tests and SMTP | Report claims were not independently corroborated by full archived implementation |
| Archive inventory | No tax sample spreadsheet; embedded SQLite database contained no tables | No original Schedule D form or authoritative tax rules |
| Sample schema | Seven columns for dividend payment records and synthetic samples | Not an official tax form |

The original report and archive are not redistributed in this package.

## User stories and acceptance criteria

| ID | User story | Acceptance criteria |
|---|---|---|
| SD-01 | As an approved staff member I can view and search dividend records | Only own tenant active records, search reference/name/TIN, paginated data |
| SD-02 | As a manager I can create a record | All seven fields validated, exact minor units, no ownership override, reference unique |
| SD-03 | As a manager I can update a record | Reuse shared validation; ignore current record for duplicate check; cross-tenant IDs return 404 |
| SD-04 | As a manager I can archive a record | Soft delete, no longer returned by active query; reference remains reserved |
| SD-05 | As an authorized importer I can load a spreadsheet | One sheet, required headers by name, file/size limits, validated data rows, all-or-none database writes |
| SD-06 | As an importer I can correct errors | Up to 40 row errors with record position and field/reason, no uploaded raw value in error text; invalid batch writes nothing |
| SD-07 | As a viewer I can inspect a record but not change it | Manage and import routes respond 403; no manage controls |
| SD-08 | As a maintainer I can configure SMTP | Private environment variables, log default, explicit console check, no test-email web route |
| SD-09 | As a reviewer I can reproduce the demonstration | Clean migrations, fixtures, instructions, test suite, CI workflow and clear limitations |

## Dividend data dictionary

| Field | DB column | Type / storage | Business rule |
|---|---|---|---|
| Customer | customer_id | FK to customers | Derived from current user; not accepted from spreadsheet or form |
| Reference | reference | varchar(40) | Uppercase canonical form; unique within customer, including archived records; editable while active |
| Recipient TIN | recipient_tin | varchar(20) | 5–20 digits as text; no official tax-ID validation |
| Recipient name | recipient_name | varchar(150) | Nonblank; no control/formula-leading characters |
| Payment date | payment_date | date | ISO Gregorian text, 1900–2100; no imposed statutory filing deadline |
| Gross | gross_minor | unsigned bigint | Positive amount; decimal text with maximum 10 whole digits and two decimals |
| Withheld | withheld_minor | unsigned bigint | Between zero and gross; entered value rather than rate-based calculation |
| Currency | currency | char(3) | ETB or USD for this demo; no FX conversion |
| Net | derived only | integer subtraction | gross_minor - withheld_minor; not stored |
| Created by | created_by | nullable FK to users | Authenticated user ID; preserved for record provenance |
| Lifecycle | created_at, updated_at, deleted_at | timestamps | Soft delete; no restore or permanent-delete UI |

Money is represented as exact integer minor units. Database uniqueness is enforced with a compound constraint. Other business constraints are enforced by shared application validation; direct DB writes are out of scope. The SQLite demo is not intended for untrusted production concurrency.

## Requirements for production use

- Actual Schedule D form, payer/recipient fields and taxpayer identifier rules.
- Jurisdiction, tax calendar (Gregorian vs other), reporting periods, tax rates and exemptions.
- Reconciliation, amendments, record approvals, audit retention, export and filing format.
- Whether references are mutable, restore/void workflows, and concurrency/version checks.
- Official supported currencies and decimal precision.
- Data classification, permissions, export rights, retention/deletion policy and compliance requirements.
- Whether team-based or central tax-administration access is allowed.

No real tax computations or compliance claims should be inferred from this sample contract. Obtain signed requirements before connecting to genuine taxpayer data.

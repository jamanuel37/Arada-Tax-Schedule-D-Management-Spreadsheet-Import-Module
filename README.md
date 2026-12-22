# Arada Tax — Schedule D Management & Spreadsheet Import

A Laravel-based **Schedule D (dividends)** management module for the Arada Tax application. It provides a centralized workflow for recording dividend payments, validating spreadsheet imports, and managing records within authorized customer accounts.

> **Scope:** This repository focuses on dividend record management and spreadsheet processing. The sample data schema is for demonstration, not an official tax form or statutory tax-calculation engine. Runtime verification is pending.

## Project context

The Schedule D module was developed within the Arada Tax application, using the existing VAT module as a reference for CRUD functionality, spreadsheet imports, and SMTP configuration.

The module follows a model-view-controller architecture with Eloquent persistence, Blade interfaces, shared validation, and role-based access control. It can be evaluated independently using a local database and synthetic sample records.

## Features

- Account-scoped list, search, pagination, detail, create, update and archive (soft delete).
- A consistent database model with customer-scoped references and exact integer minor-unit money storage.
- CSV, XLSX, XLS and ODS import code with configurable-in-code limits (10 MB, 5,000 rows, 1,000-row workbook reading windows).
- Seven-column header validation, column mapping by header name, row-level validation, duplicate detection, bounded errors, and all-or-nothing persistence.
- Authenticated, verified, active users and active customer accounts; view, manage and import permissions; cross-customer access denial.
- Private temporary storage with cleanup; no default password, public test-email endpoint, or live SMTP credentials.
- Mail transport configuration and an explicit Artisan connectivity check; local logging by default.
- PHPUnit feature and unit tests and a GitHub Actions workflow (execution pending).
- Synthetic CSV and XLSX samples, architecture diagrams, and static UI previews.

## Screens

These are **static visual previews**, not screenshots of a running PHP application. Capture real browser screenshots after running the local setup.

![Dividend records static preview](docs/screenshots/records-preview.png)

![New dividend record static preview](docs/screenshots/new-record-preview.png)

[Open static records preview](docs/preview/records.html) · [New-record preview](docs/preview/new-record.html)

## Technology stack

| Component | Technology |
|---|---|
| Backend | PHP 8.3+, Laravel 12 |
| Persistence | Eloquent ORM, SQLite locally; MySQL configuration available |
| UI | Blade, original responsive CSS (no npm build required) |
| Spreadsheet processing | Laravel Excel dependency and its PhpSpreadsheet parser |
| Authorization | Spatie Laravel Permission (v6), Laravel middleware |
| Email | Laravel Mail / SMTP, local log or array transport |
| Tests | PHPUnit 11; GitHub Actions |

The module targets Laravel 12 and PHP 8.3+. Resolve and audit Composer dependencies before running the application. The repository does not yet include a resolved `composer.lock`; commit the lock file after successful installation and audit.

## Spreadsheet format

Use `samples/schedule-d-template.csv` or `samples/schedule-d-template.xlsx`. Header order can vary; all seven unique columns must be present.

| Header | Example (synthetic) | Rule |
|---|---|---|
| reference | DEMO-D-001 | 1–40 uppercase letters/digits with dot, underscore, hyphen; unique per customer incl. archived records |
| recipient_tin | 0012345678 | 5–20 digits as text; preserves leading zeros; not jurisdiction-validated |
| recipient_name | Synthetic Recipient A | 1–150 characters; no control or formula-leading characters |
| payment_date | 2026-01-15 | ISO Gregorian date text, 1900–2100 |
| gross_amount | 1250.00 | Greater than zero; up to ten whole digits and two decimals |
| withheld_amount | 125.00 | Nonnegative; cannot exceed gross |
| currency | ETB | ETB or USD (two decimal places) |

Net dividend = gross minus recorded withholding. No withholding rate is assumed or calculated. Use fictional data only.

## Quick start

### Prerequisites

- PHP 8.3 or 8.4 CLI (64-bit), Composer 2, Git if cloning.
- PHP extensions required by Composer: PDO, PDO SQLite (or PDO MySQL), mbstring, zip, XML, DOM, SimpleXML, XMLReader, XMLWriter, GD, fileinfo, OpenSSL and ctype.
- Internet access to resolve Composer dependencies. Do not use `--ignore-platform-reqs`.

From the project directory on macOS/Linux:

```bash
cp .env.example .env
touch database/database.sqlite
composer install --no-interaction
composer audit --locked
php artisan key:generate
php artisan migrate --seed
php artisan schedule-d:demo-user demo@example.test
php artisan serve --host=127.0.0.1
```

From PowerShell (Windows):

```powershell
Copy-Item .env.example .env
New-Item -ItemType File -Path database/database.sqlite
composer install --no-interaction
composer audit --locked
php artisan key:generate
php artisan migrate --seed
php artisan schedule-d:demo-user demo@example.test
php artisan serve --host=127.0.0.1
```

Run the commands in this order **only against a fresh local demonstration database**. If the audit finds vulnerabilities, stop and resolve them; do not expose the app publicly. The demo-user command prompts for a private, 12+ character password and creates an approved synthetic customer account with the manager role. It never sends email or creates an account in a production environment.

Sign in at [http://127.0.0.1:8000/login](http://127.0.0.1:8000/login) with the chosen email and password. Then go to **Schedule D**.

Try the following:

1. Download the template.
2. Import `samples/schedule-d-valid.csv` (or the equivalent XLSX, against a fresh customer).
3. Inspect the four records, edit one, and archive one.
4. Upload `samples/schedule-d-invalid.xlsx`; check that the import is rejected without persisting any row.
5. Reupload the valid file; verify duplicate references are rejected.
6. Run `php artisan schedule-d:demo-user viewer@example.test --viewer` to create a separate local viewer account. It will have no records because the account has its own tenant. For a same-customer viewer, provision the user and assign the viewer role through the trusted admin procedure described in the security documentation.

To use MySQL, create an empty database and dedicated least-privilege user; set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` in your private `.env`, then migrate. Never point demo setup at a production tax database.

## Access control

| Capability | Viewer | Manager |
|---|---|---|
| List/search and open own customer records | Yes | Yes |
| Download blank template | Yes | Yes |
| Create/update/archive own customer records | No | Yes |
| Import validated records | No | Yes |
| Access another customer's records | No | No |

Permissions are explicit and all record lookups filter the authenticated customer's ID. Request payloads cannot override ownership. Unverified, inactive, pending or unprivileged accounts are blocked.

## Import flow

```mermaid
flowchart LR
    A[Select file] --> B[Auth, permission and size/type validation]
    B --> C[Private temporary file]
    C --> D[Read and validate headers/rows]
    D --> E{All valid and unique?}
    E -- No --> F[Report row errors; zero writes]
    E -- Yes --> G[Insert all batches in one DB transaction]
    G --> H[Commit and show count]
    G -- Unique conflict --> F
    F --> I[Delete temporary file]
    H --> I
```

Uploads are not retained. Only one sheet is allowed; XLSX/ODS decompressed-size and entry-count checks are applied; formulas are rejected. No tax return submission, official tax rate calculation, external payment, or electronic filing is performed.

See [architecture](docs/architecture.md), [requirements and business rules](docs/requirements.md), [import workflow](docs/import-contract.md), [security and email](docs/security.md), and [test plan and results](docs/testing.md).

## Run tests

```bash
php artisan test
# Or only this module:
php artisan test --filter=ScheduleD
# Check PHP syntax:
find app routes database tests config bootstrap -name '*.php' -print0 | xargs -0 -n1 php -l
```

Tests use an in-memory SQLite database, synthetic records, fake private file storage and the array mail transport. The workflow runs Composer validation, audit, PHP lint and tests on PHP 8.3/8.4. Do not add a passing build badge until the workflow actually completes successfully.

## Integrate into the original Arada Tax application

The [integration guide](integration/README.md) describes how to incorporate the module into the broader Arada Tax application. Review dependencies, existing migrations, authentication and authorization on a backed-up integration branch before applying changes.

## Repository structure

```text
app/Http/Controllers/ScheduleDController.php  resource actions
app/Http/Middleware/                        account and response protection
app/Imports/ScheduleDImport.php              spreadsheet parser + transaction
app/Models/ScheduleD.php                     record model and amounts
app/Support/ScheduleDFields.php              shared field validation
database/migrations/                         isolated schema and permission tables
database/seeders/                            explicit Schedule D permissions
resources/views/scheduleD/                   Blade screens
public/css/schedule-d.css                    module styles
routes/schedule-d.php                        module routes
samples/                                     synthetic fixtures and templates
tests/                                       unit and feature coverage
docs/                                        evidence, requirements and architecture
integration/                                 safe legacy integration guidance
.github/workflows/tests.yml                  automated checks
```

## Author

Joel Amanuel, University of Mary Washington, Bachelor of Science in Computer Science (2026).

## License

This standalone portfolio edition is released under the MIT License. See [LICENSE](LICENSE) for details.

Original Arada Tax contributions and third-party components retain their applicable copyright notices and licenses.

**Verification status:** static source and fixture checks completed. Application startup, migrations, PHPUnit, live UI behavior and SMTP delivery have not yet been verified. See [testing](docs/testing.md) for the verification plan and existing results.

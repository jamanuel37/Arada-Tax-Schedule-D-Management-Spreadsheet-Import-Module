# Selective integration into the original Arada Tax project

This guide describes integrating the standalone Schedule D module with the broader Arada Tax application. It provides module paths and an additive migration for review. Use a cloned, backed-up integration branch, never directly on production.

1. Confirm publication and modification permission. Review working tree, rotate any credentials exposed in the original archive/PDF, and remove private files from Git history if previously committed.
2. Back up the original database and source. Inspect migration history and schema. The old archive creates both conflicting user/job/VAT tables and placeholder `schedule_d`; do not run its unreviewed full migration history or `migrate:fresh` on existing data.
3. Upgrade the legacy Laravel 11 application to a supported framework version and test its original modules. This demo targets Laravel 12 / PHP 8.3 with Laravel Excel 4 and PhpSpreadsheet 5.11-compatible constraints. Dependency resolution must be performed and audited locally; preserve existing dependencies required by VAT, customers, etc.
4. Copy only the paths listed in [overlay-manifest.txt](overlay-manifest.txt). The demo's `User`, `Customers`, customer/user and permission migrations, login flow, web/console routes, database config, session config and composer manifest must **not** be copied wholesale.
5. Ensure the original user principal exposes `customer_id`, `customer` relationship, `status`, `hasVerifiedEmail()` and Spatie authorization. Customer status must equal `active`. If legacy roles differ, configure mapping explicitly. Do not auto-grant permissions to all users.
6. Replace the old `/scheduleD` and `Route::resource('schedule-d', ...)` statements in the original web routes with `require __DIR__.'/schedule-d.php';` placed **before** the legacy catch-all route `Route::get('{any}', ...)`. The provided route file includes a named compatibility redirect `scheduleD.index` for the original sidebar. Remove duplicate routes, and delete or update the legacy unreferenced `upload.blade.php` and empty `preview.blade.php` templates if they are not used elsewhere.
7. Merge the `schedule-d-imports` entry from `config/filesystems.php` into the existing disks configuration, keeping original disks intact. Merge SMTP settings only after reviewing existing mailers. Remove the legacy exposed test-email GET route. Configure real credentials exclusively via private environment variables.
8. Inspect any existing `schedule_ds` table. If absent, run **only** the additive migration in the safe integration branch:

   ```bash
   php artisan migrate --path=database/migrations/2026_12_21_000001_create_schedule_ds_table.php
   php artisan db:seed --class=ScheduleDPermissionSeeder
   php artisan route:list --path=schedule-d
   ```

   If the table already exists or the original singular `schedule_d` contains data, stop and design an explicit, backed-up data mapping/migration. The demo deliberately does not drop, rename or migrate that table blindly.

9. Assign the explicit roles to authorized users via a trusted administrator. Account-scoped access is deliberate; central administrators are not exempt from tenant isolation by default.
10. Adapt view layout/nav and logout action to the approved legacy app, or keep the standalone module layout. Add same-customer test users and rerun module/legacy regression tests. Do not modify the original user authentication implementation unless required by a reviewed migration.
11. Review email and import storage behavior, then capture screenshots using synthetic records. Do not publicly deploy until audits, dependencies and test suite pass.

## What changed in the original module

| Original file | Change |
|---|---|
| ScheduleDController.php | Complete seven resource actions, file import and template download, scoped IDs |
| ScheduleD.php | Explicit plural table, exact money storage, scoped lookup, archive lifecycle |
| ScheduleDImport.php | Replace placeholder mapping with header-driven parser and validation/transaction |
| scheduleD Blade screens | Aligned fields, named routes, listing/detail/form/import/results |
| routes/web.php | Module route extraction + canonical route and sidebar compatibility (manual merge) |
| Migration | Add new `schedule_ds` table with real demo columns; do not rewrite applied migration |
| Permission integration | Apply explicit view/manage/import permissions with active-customer guard |

Review each change in a branch and preserve legitimate earlier contributor history. This guide is not a claim that the complete legacy application has been executed or made production-ready.

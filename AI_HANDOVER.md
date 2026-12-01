# AI / Developer Handover

Updated: 2026-12-01

## Project and checkpoint

- Laravel 13 School ERP for multiple customer organizations and their schools.
- GitHub: `https://github.com/devenrdayadav99/School-laravel`.
- PolyDev Source Control confirms branch `main`, linked to the repository above, and authenticated. Before this handover task the latest recorded commit was `fd3b1bb` (`Implement academic session management`). The handover checkpoint should appear as the next `main` history entry; use Source Control history for its resulting hash.
- This checkpoint intentionally excludes database files, backups, logs, and generated framework caches. Do not infer that the local SQLite database is distributable or safe to publish.

## Runtime and stack

- Laravel 13.44.1 (`^13.17`), PHP `^8.3`; PolyDev currently provides PHP 8.4.27 via `php84`.
- Laravel Fortify; Eloquent; Blade; responsive CSS under `public/css`.
- Local development database is SQLite. MySQL connection configuration exists, but production MySQL behavior has not yet been validated.
- PHP dependencies are in Composer. The current ERP screens use static CSS; no Vite/npm build is required for them.

## Important directories

- `app/Models`: tenant, school, academic, student, user, role, and permission entities.
- `app/Policies`: authorization checks for school, organization, sessions, and students.
- `app/Http/Controllers` and `app/Http/Requests`: route actions and request validation.
- `app/Services`: session activation, student admission, scholar numbering, and academic history operations.
- `database/migrations`: additive schema history; do not edit applied migrations.
- `database/seeders`: organization/bootstrap data and permission grants.
- `resources/views`: login, dashboard, school, academic, and student pages.
- `public/css`: existing responsive styles.
- `tests/Feature`: feature/regression coverage. PHPUnit uses SQLite memory storage.

## Non-negotiable tenancy rules

```text
Platform Super Admin
└── Organization / Tenant
    └── School / Campus
        └── Academic Session → Class → optional Stream → Section
            └── Student → retained academic placement history
```

- An organization is a customer tenant; a school is a campus owned by one organization.
- Scope customer-owned records with `organization_id`; scope campus records with both `organization_id` and `school_id`.
- Never trust `organization_id`, `school_id`, or related IDs from forms. Derive scope from the authorized route/model and validate all submitted relationships against it.
- Keep database constraints, policy checks, scoped queries, and route binding aligned. A hidden menu item is not access control.
- No cross-organization parent-child access exists. Add it only with an explicit secure relationship and authorization design.
- Scholar numbers are unique and generated per school. Do not rewrite existing numbers during format changes.

## Roles and permissions

Roles: `platform_super_admin`, `organization_admin`, `school_admin`, `office_manager`, `teacher`, `parent`, `student`. The role scope and membership scope are distinct. Key permissions include `schools.manage`, `academic_sessions.manage`, `academic_structure.manage`, and `students.manage`.

`AccessControlSeeder` currently replaces role permission links using `sync()`. Do not run it against an existing database. Prefer the narrowly scoped additive `SchoolManagementAccessSeeder` / `StudentAccessSeeder` patterns (`firstOrCreate`, `syncWithoutDetaching`) for approved grants. `DatabaseSeeder` calls `AccessControlSeeder`; therefore do not run `DatabaseSeeder` on the live development DB.

Super Admin bootstrap is through the existing `erp:bootstrap-super-admin` command and password reset flow. Never add a password, reset token, reset URL, or other credential to source or handover notes.

`database/factories/UserFactory.php` uses Laravel's conventional hashed `password` value for generated test users. It is fixture-only, not a development Super Admin credential; do not reuse it for real accounts.

## Completed functionality

- Organization and school foundation/settings and existing 3-school organization.
- Fortify authentication, disabled public registration, scoped memberships, RBAC, provisioning, and role-based dashboards.
- Academic sessions with school-scoped activation and audit logs.
- Classes, streams, applicability links, sections, inactive-school access checks, and management pages.
- Student admissions, configurable per-school scholar series, private photos, pagination/search/filters, profile/edit/status, and history-preserving placement changes.
- The development DB currently contains synthetic live-test data only for the student flow; no real student data should be committed. The DB is excluded from this checkpoint.

## Database / migration safety

- Local persistent SQLite path is `database/database.sqlite`; it is runtime data and must remain out of commits.
- PHPUnit is configured in `phpunit.xml` for SQLite `:memory:`. Run tests with `php84 artisan test` and never redirect the test configuration to the persistent DB.
- Never run `migrate:fresh`, `db:wipe`, database reset, or destructive seeders. Do not delete schools, users, roles, permissions, sessions, audit logs, students, or their history.
- Do not edit applied migrations. Review new migrations, inspect all affected tables/FKs/indexes, create and verify a timestamped backup before any approved persistent migration, then apply only the intended migration.
- Rollback can drop module data. Never roll back a migration with live data without an explicit backup/recovery plan and approval.
- Never commit `.env`, SQLite files, backups, storage logs, private uploads, compiled Blade caches, or real student information. The ignore rules are in `.gitignore`; explicit checkpoint file selection is still required because the database file is already present in local Source Control history/state.

## Local run and test

For a fresh disposable database only: `composer install`, copy `.env.example` to `.env`, set a local APP_URL and SQLite path, generate the local key, then run migrations. Bootstrap organization and base roles only on that empty DB; apply the additive school/student access seeders if needed. Create a Super Admin using the reset-link command, never a hardcoded password.

PolyDev uses the PHP built-in preview server through `start_dev_server`:

```sh
php84 -S 127.0.0.1:8000 -t public
```

Tap Preview (globe) in PolyDev. Do not use `php artisan serve` in this PRoot setup.

Verification commands:

```sh
php84 artisan test
vendor/bin/pint --test
php84 artisan route:list
```

Recent recorded verification: full suite 42/42 (299 assertions); student-focused 8/8 (58 assertions); Pint and PHP syntax checks passed. Runtime preview routes were exercised with synthetic test data. Pixel/screenshot-based mobile overflow validation remains outstanding.

## Current academic/student data shape

- Organization 1 is S.N. Education Society; schools 1–3 are the existing campuses.
- Current session: `2026-27`, active at school 1.
- Student data stores student profile details separately from `student_academic_records`. Each promotion/transfer appends history and closes the prior current placement.
- `school_student_number_settings` owns school-specific format/counter; `students` enforces tenant/school scholar-number uniqueness.
- Local live test setup includes a synthetic TEST class and section and one synthetic TEST student. Do not delete it without approval; do not include identifying record data in docs or commits.

## Git workflow

PolyDev Source Control is the project's Git interface; shell Git and GitHub tokens are unavailable. Use `mcp__polydev__git_status` to inspect changes/history. `mcp__polydev__git_commit` commits and pushes to the linked repository, so pass an explicit source-only path list. Never select `.env`, `database/database.sqlite`, SQLite backups, `storage/logs`, `storage/framework/views`, or other generated/user data. Do not force-push or change branch/visibility.

## Do not change without approval

- Existing persisted records, tenant/school IDs, auth users, role assignments, permissions, active sessions, audit logs, or student records.
- Applied migration files, database-reset behavior, authentication/RBAC architecture, or permission semantics.
- Repository remote, branch, visibility, commit history, or any destructive data operation.
- Do not start another ERP module as part of this handover checkpoint.

## Next module and launch priorities

The next approved development area is **Fee Management**. Design fee heads/structures, payment receipts, concessions, balances, and reports as organization/school/session scoped. Add auditability, safe payment handling, permissions, constraints, and isolated feature tests before adding UI workflows. Keep tenant isolation and data preservation ahead of feature breadth, with a secure production-ready milestone targeted for **1 April 2027**.

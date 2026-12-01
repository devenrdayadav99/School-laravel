# School ERP

Multi-tenant School ERP for customer organizations that operate one or more schools. One organization owns its schools; student, academic, and administrative records are scoped to both organization and school.

## Technology

- Laravel 13.44.1 (`laravel/framework` `^13.17`), PHP 8.3+ (PolyDev currently runs PHP 8.4.27)
- Laravel Fortify authentication and the project's permission/role RBAC
- SQLite for local development and isolated in-memory SQLite for PHPUnit
- MySQL connection configuration is available for deployments
- Blade views and responsive CSS; no frontend package build is needed for the current screens

## Local installation

Use a disposable development database for a new checkout. Do not replace or reset an existing project's database.

1. Install PHP dependencies with `composer install`.
2. Create the local environment file: `cp .env.example .env`. Never commit `.env`.
3. Set `APP_URL`, `DB_CONNECTION=sqlite`, and (optionally) an absolute `DB_DATABASE` path. For a simple local setup, use file sessions, file cache, synchronous queues, and `MAIL_MAILER=log`.
4. Create an empty SQLite file if needed, then run `php84 artisan key:generate`.
5. On a new, empty database only, run `php84 artisan migrate`.
6. On that new database only, initialize organization and base access data with `php84 artisan db:seed --class='Database\Seeders\DatabaseSeeder'`. If needed, run the additive permission seeders with `php84 artisan db:seed --class='Database\Seeders\SchoolManagementAccessSeeder'` and `php84 artisan db:seed --class='Database\Seeders\StudentAccessSeeder'`.
7. Create the first Platform Super Admin through `php84 artisan erp:bootstrap-super-admin "Admin Name" "admin@example.test"`. It sends a password setup link through the configured mailer; it does not print or store a password in this guide.

`DatabaseSeeder` invokes `AccessControlSeeder`, which uses `sync()` for role permissions. Treat it as first-run setup for a new database. Do not run `DatabaseSeeder` or `AccessControlSeeder` against an existing live database. The school-management and student access seeders use additive grants.

Academic sessions are managed in the UI. The academic structure seeder creates default classes and streams only; sections still need to be configured for each school/session.

## Run in PolyDev

Start the local preview with PolyDev's `start_dev_server` mechanism using:

```sh
php84 -S 127.0.0.1:8000 -t public
```

Then tap the Preview (globe) button. Do not use `php artisan serve` in this PRoot environment. The application document root is `public/`.

## Tests and checks

```sh
php84 artisan test
vendor/bin/pint --test
php84 artisan route:list
```

`phpunit.xml` points tests to SQLite `:memory:`. Tests may run migrations and seeders inside that isolated test database; they do not require the persistent development SQLite file.

## Completed areas

- Organization and school foundation, including the existing three schools
- Authentication, password reset foundation, scoped memberships, roles, permissions, and provisioning
- Academic sessions with active-session assignment and activation audit history
- School academic structure: classes, streams, class-stream applicability, and sections
- Student admissions, school-specific scholar numbering, profile management, search, filters, status, private photos, and academic history

See [PROJECT_STATUS.md](PROJECT_STATUS.md) for current records and limitations, and [AI_HANDOVER.md](AI_HANDOVER.md) for architecture and continuation rules.

## Data and security

The checked-in example environment contains placeholders only. Keep `.env`, database files, backups, logs, private uploads, and compiled framework cache out of commits. Before applying a migration to a populated database, review it, create and integrity-check a timestamped backup, and apply only the approved migration. Never use `migrate:fresh`, `db:wipe`, or reset commands on project data.

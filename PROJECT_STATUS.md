# Project Status

Updated: 2026-12-01

## Overview

The project is a Laravel 13.44.1 multi-tenant SaaS School ERP running on PHP 8.4.27 in PolyDev. The current customer organization is S.N. Education Society, with three schools. Feature development is staged; the fee module has not started.

## Completed modules

1. **Foundation:** organizations, schools, organization/school settings, memberships, and tenant-scoped relationships.
2. **Authentication and RBAC:** Fortify login/password-reset foundation, no public registration, scoped role assignments, permission checks, administrator provisioning, dashboards.
3. **Academic sessions:** school-specific sessions, activation assignment, one active session per school, activation/deactivation audit events.
4. **Academic structure:** school-specific classes, configurable streams and class applicability, session/class/stream-scoped sections.
5. **Student management:** admission, unique school scholar numbers and configurable format, profile/details, private optional photo, list/search/filter/pagination, editing, status, and retained academic placement history.

## Tenant architecture

```text
Platform Super Admin
└── Organization / Tenant
    └── School / Campus
        └── Academic Session → Class → optional Stream → Section
            └── Students and student academic records
```

Every customer organization is a separate tenant. A school belongs to exactly one organization. Tenant-owned records carry `organization_id`; campus-owned data also carries `school_id`. Composite foreign keys, scoped queries, policies, validation, and route binding enforce that related academic records belong to the same organization and school. A parent/guardian account and cross-school child relationship are not yet implemented.

## Existing development records

- Organization **1**: S.N. Education Society.
- Schools **1–3**: Shri Sai Nath Higher Secondary School; Shri Sai Nath Middle School; Small Children Middle School.
- Existing academic session: **2026-27**, assigned active to school 1.
- A clearly labeled synthetic TEST class, section, and student were created for local live testing in school 1. The local SQLite database is runtime data and is excluded from this checkpoint; this document does not include the test student's identifying details.

## Schema overview

- Foundation: `organizations`, `schools`, organization/school settings and memberships.
- Access: `users`, `roles`, `permissions`, `permission_role`, and scoped role assignment tables.
- Academic sessions: `academic_sessions`, `school_active_academic_sessions`, `academic_session_activation_logs`.
- Academic structure: `academic_classes`, `academic_streams`, `academic_class_streams`, `academic_sections`.
- Students: `school_student_number_settings`, `students`, `student_academic_records`.
- Student scholar number uniqueness is enforced on organization + school + number. Number settings and counters are school-specific.
- Student academic records retain past placements. A current-placement marker with a scoped unique constraint prevents multiple current placements per student. Foreign keys restrict destructive deletes.

The migration history is additive through `2026_11_30_151800_create_student_management_tables`. The development database has these migrations applied; automated tests use an isolated in-memory database.

## Roles and access

Roles: Platform Super Admin, Organization Admin, School Admin, Office Manager, Teacher, Parent, Student. Permission assignments are separate from scoped organization/school membership. Current management permissions include `schools.manage`, `academic_sessions.manage`, `academic_structure.manage`, and `students.manage`. Users must pass both scope and permission checks; UI visibility is not the authorization boundary.

`AccessControlSeeder` uses `sync()` and may replace a role's permission set. Do not run it or `DatabaseSeeder` on an existing populated database. `SchoolManagementAccessSeeder` and `StudentAccessSeeder` use `firstOrCreate` and `syncWithoutDetaching` for additive grants.

## Current status and limitations

- Current development database: SQLite at `database/database.sqlite`; do not commit it.
- Academic sessions exist for school 1. Academic sessions/classes/sections still need appropriate setup in each school before student admissions there.
- Student photo files are stored on the private local disk and served through an authenticated, policy-checked route.
- Responsive mobile layouts and collapsible dashboard navigation exist. A screenshot-based viewport/overflow audit has not been completed.
- Fees, attendance, exams/report cards, parent portal/PWA, dynamic school websites, subscriptions, domain mapping, and broader analytics remain future work.
- MySQL is configured as a supported connection, but the verified development/test setup is SQLite; production MySQL deployment validation remains outstanding.

## Verification

Latest full isolated suite: **42 tests, 299 assertions passed**. Student-focused suite: **8 tests, 58 assertions passed**. Pint and PHP syntax checks passed. Student routes register and authenticated live route checks succeeded during local TEST data validation. Automated test database configuration is in `phpunit.xml` (`sqlite`, `:memory:`).

## Roadmap

1. Fee Management: fee heads, structures, invoices/receipts, concessions, balances, auditability, tenant-safe reports.
2. Parent/guardian and student access with explicit within-organization relationships.
3. Attendance and notifications.
4. Exams, grading, and report cards.
5. School website/CMS and parent PWA/push notifications.
6. SaaS plans/limits, storage quotas, domain/subdomain mapping, and cross-tenant operational reporting.

Prioritize a secure, supportable launch by **1 April 2027**. Each phase must preserve tenant isolation, existing data, regression coverage, and reversible additive migrations.

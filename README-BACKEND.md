# Backend foundation

This project remains classic PHP. The backend foundation provides secure sessions, CSRF protection, request validation, contact-form handling, rate limiting, security headers, safe exception handling and a lazy PDO/MySQL connection factory.

## Database boundary

The application does not create a database, tables, migrations, SQL queries, models, repositories or database data. Those are intentionally outside this implementation. The PDO connection factory only opens a MySQL connection when a future feature explicitly calls it.

phpMyAdmin is an administration interface; the application connects to the MySQL/MariaDB server itself.

Configure these environment variables in Apache/PHP before enabling database-backed features:

- APP_ENV=production
- APP_BASE_URL=/my-project
- DB_HOST=127.0.0.1
- DB_PORT=3306
- DB_NAME=your_database_name
- DB_USER=your_database_user
- DB_PASSWORD=your_database_password

Do not commit credentials or place them in public PHP files.

## Contact form

The contact form uses PHP mail(). Configure CONTACT_TO_EMAIL and CONTACT_FROM_EMAIL. The hosting/server must have a working mail transport. A successful PHP mail() return value means the message was accepted by the local mail transport, not that delivery to the recipient was confirmed.

## PHP requirements

- PHP 8.1+
- pdo_mysql for future MySQL connection use
- Apache with .htaccess / mod_headers support for the included directory and response protections

## Security notes

- Session cookies are HttpOnly, SameSite=Lax and Secure on HTTPS.
- Session strict mode and cookie-only sessions are enabled.
- CSRF tokens protect the contact POST.
- Contact submissions are validated server-side and rate-limited by client IP.
- Rate-limit metadata is kept in the operating system temporary directory, not in a database or project data folder.
- Content Security Policy, clickjacking protection, MIME sniffing protection, referrer policy and a restrictive permissions policy are sent.
- Uploads are not currently accepted by any endpoint. The uploads directory blocks executable file extensions.
- Database-backed login, roles, admin CRUD and persistent content management are not implemented because no schema or database queries were requested.


## Authentication (Phase 2)

See [AUTHENTICATION-SETUP.md](AUTHENTICATION-SETUP.md) for registration, login, logout, password reset, session policy, and the required database migration. Reset email delivery requires `APP_PUBLIC_URL` and `CONTACT_FROM_EMAIL` in the PHP process environment.


## Authorization / RBAC (Phase 3)

See [AUTHORIZATION-SETUP.md](AUTHORIZATION-SETUP.md) for server-side permission checks, multi-role permission aggregation, and role management service usage. Implementation details and local verification checklist are in [PHASE-3-REPORT.md](PHASE-3-REPORT.md).

## Content management and service catalog (Phase 4)

See [CMS-SETUP.md](CMS-SETUP.md) for authorized content CRUD, publication rules, public catalog reads, packages/prices, portfolio, testimonials and public settings. Implementation and environment verification status are tracked in [PHASE-4-REPORT.md](PHASE-4-REPORT.md).

## Clients, contact and project requests (Phase 5)

See [CLIENTS-REQUESTS-SETUP.md](CLIENTS-REQUESTS-SETUP.md) for persistent contact submissions, project request workflow, client ownership, feedback rules and [PHASE-5-MIGRATION.sql](PHASE-5-MIGRATION.sql). Implementation status and environment checklist are in [PHASE-5-REPORT.md](PHASE-5-REPORT.md).


## Project execution and tasks (Phase 6)

See [PROJECTS-TASKS-SETUP.md](PROJECTS-TASKS-SETUP.md) for accepted-request conversion, project membership, task lifecycle, progress calculation and project/client/team-member access rules. Implementation and environment verification status are tracked in [PHASE-6-REPORT.md](PHASE-6-REPORT.md).

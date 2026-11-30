# Backend foundation

This project remains a classic PHP website. Vite is used only to bundle frontend assets. The current backend foundation includes secure sessions, CSRF protection, request validation, contact-form email handling, rate limiting, security headers, exception handling and a lazy PDO/MySQL connection factory.

## Requirements

- PHP 8.1 or newer
- `pdo_mysql` for database-backed features (not yet used by the current request flow)
- Apache with `.htaccess` and `mod_headers` support
- Node.js version supported by `package.json` for Vite asset builds

## Environment configuration

See [`.env.example`](.env.example) for the complete variable-name template.

Important: the application currently reads variables using PHP `getenv()`; it does **not** parse `.env` files. Define the variables in the Apache/PHP runtime or local development environment. Never commit a real `.env` file or credentials.

Variables:

- `APP_ENV`: `development` or `production`
- `APP_BASE_URL`: local base path (for example `/my-project`)
- `VITE_DEV_SERVER`: Vite development server URL
- `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`: database connection settings
- `CONTACT_TO_EMAIL`, `CONTACT_FROM_EMAIL`: contact form mail transport settings

## Database boundary

The approved schema snapshot is currently stored in the repository root as `creative_technology_group (3).sql`. It defines 31 tables and includes baseline data for currencies, roles, permissions and role-permissions.

The application does not yet execute database queries or call `DatabaseConnection::connect()`. The PDO class is a connection factory only. Database connection, repositories, transactions and migration execution belong to backend roadmap phase one.

See [`DATABASE-BASELINE.md`](DATABASE-BASELINE.md) for the schema snapshot, migration policy and the legacy stored-procedure warning. Do not run the `apply_safe_database_fixes` procedure: its body still refers to the removed `users.role_id` column and requires review against the current schema.

phpMyAdmin is an administration interface; the PHP application connects directly to the MySQL/MariaDB server.

## Backend architecture

See [`BACKEND-ARCHITECTURE.md`](BACKEND-ARCHITECTURE.md) for layer responsibilities, dependency direction, coding conventions, error/logging policy and test strategy.

The architecture remains classic PHP. No framework, ORM, Composer autoloader or separate API framework is introduced by the foundation phase.

## Tests and quality checks

Run the dependency-free foundation tests:

```bash
php tests/run.php
```

Run PHP syntax checks on changed PHP files:

```bash
php -l tests/run.php
php -l app/bootstrap.php
```

GitHub Actions runs syntax checks and the foundation test suite on PHP 8.1 and 8.5 for pushes to the phase-zero branch and pull requests to `main`.

The current test suite does not connect to MariaDB. Real database connectivity and repository integration tests are phase-one work.

## Contact form

The contact form currently uses PHP `mail()`; submissions are not persisted in the database yet. Configure `CONTACT_TO_EMAIL` and `CONTACT_FROM_EMAIL`, and ensure the hosting server has a working mail transport.

A successful `mail()` return value means the message was accepted by the local mail transport, not that delivery to the recipient was confirmed. The success message is intentionally phrased as form processing and does not promise confirmed delivery or database persistence.

## Current implementation boundary

Implemented foundation:
- secure session configuration and CSRF token handling
- server-side validation and rate limiting for contact submissions
- security headers and protected application directory
- safe production exception response
- lazy PDO connection factory
- Vite asset loading
- dependency-free PHP foundation tests and CI checks

Not implemented yet:
- actual database connection/query execution
- repositories and domain services backed by SQL
- authentication, password reset and RBAC
- database-backed contact message persistence
- admin CRUD, project workflow and messaging

See [`ROADMAP-BACKEND.md`](ROADMAP-BACKEND.md) for the phased delivery plan and [`BACKEND-PHASE-0-REPORT.md`](BACKEND-PHASE-0-REPORT.md) for the current phase-zero implementation report.

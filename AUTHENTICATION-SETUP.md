# Authentication setup

## 1. Apply the database migration

Back up the database first, then execute `PHASE-2-AUTH-MIGRATION.sql` against `creative_technology_group`. The script is idempotent and adds `users.session_version` only if it is missing.

## 2. Configure the runtime environment

Set these environment variables for the Apache/PHP process:

- `APP_PUBLIC_URL`: full public base URL including the installation path (for XAMPP: `http://localhost/my-project`)
- `CONTACT_FROM_EMAIL`: valid sender address for password reset messages
- Existing database variables: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`

The repository's `.env.example` is documentation only. The application reads process environment variables and does not parse `.env` files.

Password reset email uses PHP `mail()`. A true return means the local mail transport accepted the message, not that the recipient received it.

## 3. Routes

- `?page=register`
- `?page=login`
- `?page=account`
- `?page=forgot-password`
- `?page=reset-password&token=...`

Logout and password change are POST-only operations protected by CSRF.

## 4. Password and session behavior

- Password minimum: 12 characters.
- Login: 5 failed attempts lock the account for 15 minutes; IP/email rate limits also apply.
- Idle session timeout: 30 minutes.
- Absolute session lifetime: 12 hours.
- Password change/reset increments `users.session_version`, invalidating existing sessions when next checked.
- Reset token: 32 random bytes, SHA-256 stored hash, 60-minute expiry, one-time use.

## 5. Roles

Registration does not accept or assign roles. Role assignment and authorization belong to Phase 3 (RBAC). Never add a role selector to public registration.

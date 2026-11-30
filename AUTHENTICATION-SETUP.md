# Authentication setup

## Database migration
Back up the database, then execute `PHASE-2-AUTH-MIGRATION.sql` against `creative_technology_group`. The script is idempotent and adds `users.session_version` only if missing.

## Runtime environment
Set `APP_PUBLIC_URL` (full public URL including installation path) and `CONTACT_FROM_EMAIL` in the Apache/PHP process environment, along with the existing database variables. For XAMPP, APP_PUBLIC_URL may be `http://localhost/my-project`.

The `.env.example` file is documentation only. The application reads process environment variables and does not parse .env files. Password reset email uses PHP `mail()`; a true return means local mail transport accepted the message, not that the recipient received it.

## Routes
- `?page=register`
- `?page=login`
- `?page=account`
- `?page=forgot-password`
- `?page=reset-password&token=...`

Logout and password change are POST-only and CSRF-protected.

## Security policy
- Password length: at least 12 characters and no more than 72 bytes (safe with bcrypt-based PASSWORD_DEFAULT).
- 5 failed login attempts lock an account for 15 minutes; IP/email rate limits also apply.
- Idle session timeout: 30 minutes; absolute lifetime: 12 hours.
- Password change/reset increments `users.session_version`, invalidating existing sessions on their next request.
- Reset token: 32 random bytes, SHA-256 stored hash, 60-minute expiry, one-time use.
- Public registration does not accept or assign roles. Role assignment and authorization belong to Phase 3 (RBAC).

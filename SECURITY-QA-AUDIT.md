# Security & QA Audit — Phase 8 / Pre-Phase 9

**Date:** 2026-12-01  
**Branch:** `feature/phase-8-admin-portal`  
**Pull request:** [#20](https://github.com/amir-jafari888/creative-group-website/pull/20)

## Executive summary

A code-level security and quality audit was performed across the authentication, RBAC, project/task, client-request, CMS, messaging, attachment-storage, routing, and deployment configuration paths.

The audit found and fixed several issues, including a privilege-escalation path in RBAC and project/task lifecycle consistency problems. CI was expanded to include a real MariaDB 10.4.32 schema/migration job, frontend build and dependency checks, Composer dependency audit, PHP lint, and PHPUnit.

## Findings fixed

1. **RBAC privilege escalation**
   - A user with `roles.manage` could previously assign `super_admin` or manipulate a different role to acquire role-management capability.
   - Only a current `super_admin` can now grant/revoke the `super_admin` role or grant/revoke `roles.manage` through another role.
   - Permission synchronization now locks the role row and evaluates protected permissions inside the transaction.
   - Role-management transactions use the injected PDO connection.
   - Added regression tests for direct and indirect privilege escalation.

2. **Project/task lifecycle integrity**
   - Completed/cancelled projects previously accepted new tasks and could have completed tasks reopened or edited.
   - Task creation, editing, status transitions, project completion, and membership changes now serialize on a locked project row in transactional paths.
   - Terminal projects reject task and membership additions.
   - Added regression tests for completed-project invariants.

3. **Portfolio URL output hardening**
   - Public portfolio output now renders external links only when the URL is valid and uses HTTP/HTTPS, protecting against unsafe legacy database values.
   - CMS write validation continues to reject non-HTTP(S) project URLs.

4. **CMS media path validation**
   - Managed media fields now accept only approved raster image extensions (JPG/JPEG/PNG/WebP/AVIF/GIF).
   - Executable file extensions and traversal paths are rejected.

5. **Attachment storage safety and durability**
   - Production now requires an explicitly configured absolute `MESSAGE_STORAGE_PATH`; the temporary fallback is Development-only.
   - Attachment metadata insertion rechecks conversation state under a row lock after the file has been moved, and removes the staged file if the DB operation fails.
   - Message sends and conversation close/reopen operations serialize on the conversation row.
   - Setup docs include PHP upload size requirements.

6. **Rate-limit file isolation**
   - Rate-limit files now live in a private temporary directory.
   - POSIX permissions are restricted to the application user; Windows uses inherited ACLs rather than POSIX mode-bit checks.
   - Added a rate-limit enforcement test.

7. **Authenticated-page caching**
   - Account, admin, and client portal responses now use private no-store cache headers.

8. **Secret/generated-file hygiene**
   - `.gitignore` now excludes `.env`, other environment-specific files, Composer vendor files, PHPUnit cache, and generated build output while preserving `.env.example`.
   - Root Apache rules already deny direct access to environment files, SQL dumps, package manifests, and repository metadata.

9. **Admin dispatch cleanup**
   - Removed a duplicate role-revoke action branch.

## Additional access-control finding fixed

10. **Staff project visibility and dashboard metrics**
    - The seeded `staff` role has `projects.view`, which previously granted global visibility to every project.
    - Global project visibility now requires `projects.manage`; otherwise projects are restricted to the linked client or assigned team membership.
    - Dashboard project/task counts use the same access scope to avoid leaking global totals.
    - Added unit and HTTP regression checks with two separate customers and an unassigned project.

11. **Client portal rendering**
    - Fixed the progress field binding and removed a duplicate messaging root; added template regression coverage.

## Automated verification

Latest verified code revision at the time of this report:

- **PHPUnit:** 77 tests, 141 assertions — passed.
- **PHP lint:** passed.
- **Frontend dependency audit:** `npm audit --audit-level=high` — passed.
- **Frontend build:** `npm run build` — passed.
- **PHP dependency audit:** `composer audit` — passed.
- **MariaDB 10.4.32:** schema import — passed.
- **HTTP integration:** real PHP built-in server + MariaDB fixtures; admin/staff/customer login, role-scoped project access, client data isolation, internal-note privacy, CSRF rejection, attachment upload/download, contact/request persistence, task transition, and idempotent request conversion — passed.
- **Playwright:** browser rendering and responsive overflow checks at 390/768/1440px are now part of CI; final run status is tracked in the latest workflow.
- **MariaDB migrations:** Phase 2 authentication migration and Phase 5 client-user-link migration — passed.
- **MariaDB schema smoke:** required tables/columns, InnoDB engines, and client-user foreign key — passed.

CI run: [GitHub Actions](https://github.com/amir-jafari888/creative-group-website/actions/runs/46693573711) — PHP, frontend, MariaDB, HTTP integration and Playwright all passed.
- [Playwright screenshot artifact](https://github.com/amir-jafari888/creative-group-website/actions/runs/46693573711/artifacts/15512433437)

## Not verified by this audit

These checks require the actual owner-controlled local or deployed environment and must not be inferred from CI:

- Real Apache/XAMPP on the owner's Windows host (CI uses PHP's built-in server).
- Cross-browser Firefox/WebKit rendering; current Playwright smoke uses Chromium.
- Actual login, registration, password-reset email delivery, and SMTP/mail configuration.
- Real upload/download behavior on the Windows host and its NTFS ACLs.
- Correct absolute production `MESSAGE_STORAGE_PATH`, directory permissions, backup, and restore.
- HTTPS termination/reverse-proxy behavior, HSTS, and production environment variables.
- Real end-to-end authorization using the owner's seeded admin, staff, and customer accounts.
- Cross-browser responsive visual review and accessibility checks.
- Production database backup and restore rehearsal.

The CI MariaDB database is disposable and isolated. No migration was executed against the owner's local database.

## Remaining owner acceptance

See [PHASE-8-OWNER-TEST-PLAN.md](PHASE-8-OWNER-TEST-PLAN.md). The owner only needs to perform the final browser/visual and real-environment acceptance checks after the PR chain is integrated and the local environment is configured.

## Status

This audit does not authorize merging. PRs remain in their feature-branch dependency chain; merge order and approval remain the owner's decision.

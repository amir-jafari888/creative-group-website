# Phase 8 — Admin and Client Portal

## Delivered scope
- Role-aware admin entry guarded by existing RBAC permissions.
- Operational dashboard with permission-filtered aggregate metrics; audit activity is restricted to roles.manage.
- Admin sections for clients, requests, contact messages, projects, CMS services/packages/portfolio/testimonials, settings, roles and project tasks.
- Server-side POST actions use CSRF, existing domain services, PRG redirects and escaped output.
- Request workflow actions, accepted-request conversion, contact status changes, project status changes, task creation/status transition, role creation/assignment and CMS create/archive actions.
- Customer portal lists projects through ProjectTaskService ownership/member checks and opens project conversations through the authenticated messaging API.
- Staff with projects.view are scoped to assigned projects; only projects.manage grants global project visibility. Dashboard project/task metrics follow the same scope.
- Project/task terminal-state operations serialize on project row locks; completed/cancelled projects reject new tasks or task changes.
- Production attachment storage requires an absolute MESSAGE_STORAGE_PATH outside the document root.
- Customer and team messaging UIs send/read messages, render attachments safely and upload/download files through the authenticated API.
- Authorized staff with messages.manage are added as conversation participants when they reply, preserving the participant-only write rule.

## CI verification
- GitHub Actions PHP quality checks: successful on PHP 8.2.
- PHP lint: passed.
- PHPUnit: 77 tests, 141 assertions, passed.
- PHP dependency audit: passed.
- Frontend dependency audit and production build: passed.
- MariaDB 10.4.32 schema import and Phase 2/5 migration smoke: passed.
- HTTP/API integration against a disposable MariaDB database: passed (authentication, role-scoped access, two-client isolation, CSRF, internal-note privacy, attachments, contact/request persistence, task transition and idempotent request conversion).
- Playwright/Chromium: admin/client portal render and horizontal-overflow checks at 390, 768 and 1440px: passed.
- Run: https://github.com/amir-jafari888/creative-group-website/actions/runs/46695171052
- Browser screenshots: https://github.com/amir-jafari888/creative-group-website/actions/runs/46695171052/artifacts/15514290475

## Configuration / database
- No new database tables or schema changes.
- Customer-owned project visibility requires Phase 5 clients.user_id migration. Accounts are never linked by email alone.
- Configure MESSAGE_STORAGE_PATH outside document root; PHP fileinfo is required for attachments.

## Limitations
- Server-rendered PHP UI; CMS creation uses JSON payloads to avoid guessing per-entity fields. Advanced editing/media UX should be refined alongside the public-site redesign.
- Messaging is request/response on demand, not WebSocket/push.
- CI uses MariaDB and Chromium in disposable Linux containers; it does not certify the owner's Windows XAMPP, NTFS permissions, real SMTP delivery, reverse-proxy TLS or full Firefox/WebKit compatibility.
- Review PHASE-8-OWNER-TEST-PLAN.md before local acceptance.

# Phase 8 — Admin and Client Portal

## Delivered scope
- Role-aware admin entry guarded by existing RBAC permissions.
- Operational dashboard with permission-filtered aggregate metrics; audit activity is restricted to roles.manage.
- Admin sections for clients, requests, contact messages, projects, CMS services/packages/portfolio/testimonials, settings, roles and project tasks.
- Server-side POST actions use CSRF, existing domain services, PRG redirects and escaped output.
- Request workflow actions, accepted-request conversion, contact status changes, project status changes, task creation/status transition, role creation/assignment and CMS create/archive actions.
- Customer portal lists projects through ProjectTaskService ownership/member checks and opens project conversations through the authenticated messaging API.
- Customer and team messaging UIs send/read messages, render attachments safely and upload/download files through the authenticated API.
- Authorized staff with messages.manage are added as conversation participants when they reply, preserving the participant-only write rule.

## CI verification
- GitHub Actions PHP quality checks: successful on PHP 8.2.
- PHP lint: passed.
- PHPUnit: 64 tests, 120 assertions, passed.
- Run: https://github.com/amir-jafari888/creative-group-website/actions/runs/46684033772
- Tests use SQLite; MariaDB/XAMPP and real browser checks remain unverified.

## Configuration / database
- No new database tables or schema changes.
- Customer-owned project visibility requires Phase 5 clients.user_id migration. Accounts are never linked by email alone.
- Configure MESSAGE_STORAGE_PATH outside document root; PHP fileinfo is required for attachments.

## Limitations
- Server-rendered PHP UI; CMS creation uses JSON payloads to avoid guessing per-entity fields. Advanced editing/media UX should be refined alongside the public-site redesign.
- Messaging is request/response on demand, not WebSocket/push.
- CI unit tests do not certify MariaDB/XAMPP, real browser, upload filesystem or mail transport.
- Review PHASE-8-OWNER-TEST-PLAN.md before local acceptance.

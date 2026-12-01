# راهنمای فاز ۶ — مدیریت پروژه و وظایف

## ساخت سرویس

```php
$service = new ProjectTaskService(DatabaseManager::connection());
```

تمام عملیات مدیریتی باید از Service سمت سرور فراخوانی شوند؛ پنهان‌کردن کنترل‌ها در UI جایگزین Authorization نیست.

## تبدیل درخواست پذیرفته‌شده به پروژه

```php
$projectId = $service->createProjectFromAcceptedRequest($actorUserId, $requestId, [
    // اختیاری: title, description, priority, budget, currency, start_date, deadline
]);
```

درخواست باید `accepted` باشد. فراخوانی مجدد برای همان درخواست، شناسه پروژه موجود را برمی‌گرداند. `projects.request_id` در Schema unique است. مبلغ/ارز پکیج snapshot شده بر بودجه بازه‌ای درخواست اولویت دارد؛ در نبود قیمت پکیج، سقف و سپس کف بودجه استفاده می‌شود.

## پروژه‌ها

- `listProjects(actorId, page, perPage, status)`: مدیر دارای `projects.view` همه پروژه‌ها را می‌بیند؛ مشتری فقط پروژه‌های پروفایل متصل خود را؛ عضو تیم فقط پروژه‌هایی که عضو آن است.
- `getProject(actorId, projectId)`: جزئیات، اعضا و progress را پس از بررسی مالکیت/عضویت برمی‌گرداند.
- `updateProject(actorId, projectId, fields)`: با `projects.manage`.
- `updateProjectStatus(actorId, projectId, status)`: با `projects.manage` و گردش‌کار معتبر.

وضعیت‌های پروژه: `planning -> in_progress -> on_hold/completed/cancelled`؛ از `on_hold` می‌توان به `planning` یا `in_progress` برگشت. وضعیت‌های `completed` و `cancelled` نهایی‌اند. پروژه فقط وقتی completed می‌شود که وظیفه باز نداشته باشد.

## اعضا

- `addProjectMember(actorId, projectId, teamMemberId, role)`
- `removeProjectMember(actorId, projectId, teamMemberId)`

هر دو به `projects.manage` نیاز دارند. عضو باید در `team_members` فعال و به یک حساب فعال متصل باشد. مسئول وظیفه باید قبلاً عضو همان پروژه شده باشد. حذف عضو دارای وظیفه باز مسدود می‌شود تا مسئولیت بدون صاحب نماند.

## وظایف

- `createTask(actorId, projectId, data)`
- `updateTask(actorId, taskId, data)`
- `listTasks(actorId, projectId, page, perPage, status)`
- `transitionTask(actorId, taskId, nextStatus)`

ساخت/ویرایش وظیفه به `tasks.manage` نیاز دارد. عضو تیم فقط می‌تواند وضعیت وظیفه‌ای را تغییر دهد که به خودش تخصیص یافته؛ مدیر دارای `tasks.manage` می‌تواند وظایف پروژه را مدیریت کند.

وضعیت وظیفه: `todo -> in_progress -> review/completed` با مسیرهای بازگشت محدود و `cancelled`. اولویت‌ها: `low, normal, high, urgent`. تاریخ موعد نمی‌تواند قبل از تاریخ شروع باشد.

## Progress و تاریخچه

`progress_percent = round(completed_tasks / total_tasks * 100)`. پروژه بدون وظیفه ۰٪ است. رویدادهای اصلی در `activity_logs` ثبت می‌شوند؛ این جدول تاریخچه تغییرات کسب‌وکار است، نه event sourcing کامل.

## پیش‌نیاز محیط

برای دسترسی مشتری، اجرای `PHASE-5-MIGRATION.sql` لازم است تا `clients.user_id` اضافه شود. این Migration هنوز خودکار اجرا نمی‌شود و باید توسط مالک دیتابیس در phpMyAdmin اجرا شود.

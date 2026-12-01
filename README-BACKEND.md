# Backend — Creative Technology Group

این مخزن یک وب‌سایت کلاسیک PHP است و Vite فقط برای build کردن assetهای فرانت‌اند استفاده می‌شود. معماری PHP حفظ شده و لایه‌های Repository، Service، Controller و Middleware مسئولیت‌های جدا دارند.

## نیازمندی‌ها و پیکربندی

- PHP 8.1+
- MariaDB 10.4+ / MySQL
- افزونه‌های PDO، `pdo_mysql` و `fileinfo`
- Composer و PHPUnit برای توسعه و تست
- تنظیم Environment Variables مطابق `.env.example` و [DATABASE-USER-SETUP.md](DATABASE-USER-SETUP.md)

رمز دیتابیس، کلیدها و اطلاعات محرمانه نباید وارد Git شوند. برنامه باید با حساب دیتابیس محدودشده اجرا شود، نه حساب root/phpMyAdmin.

## ساختار بک‌اند

- `app/Core`: اتصال PDO، مدیریت اتصال/تراکنش، Session، CSRF، Validation و Rate Limiting
- `app/Repositories`: Queryهای پارامتری و دسترسی داده
- `app/Services`: قواعد کسب‌وکار، RBAC و workflow
- `app/Controllers`: مدیریت درخواست‌های HTTP
- `app/Middleware`: احراز هویت و مجوز
- `tests/Unit`: تست‌های PHPUnit

## فازهای پیاده‌سازی‌شده در زنجیره PR

| فاز | موضوع | مستندات |
|---|---|---|
| 1 | لایه دسترسی دیتابیس | [PHASE-1-REPORT.md](PHASE-1-REPORT.md) |
| 2 | احراز هویت و حساب کاربری | [AUTHENTICATION-SETUP.md](AUTHENTICATION-SETUP.md) |
| 3 | RBAC و مجوزها | [AUTHORIZATION-SETUP.md](AUTHORIZATION-SETUP.md) |
| 4 | CMS و کاتالوگ خدمات | [CMS-SETUP.md](CMS-SETUP.md) |
| 5 | مشتریان، تماس و درخواست پروژه | [CLIENTS-REQUESTS-SETUP.md](CLIENTS-REQUESTS-SETUP.md) |
| 6 | مدیریت پروژه و وظایف | [PROJECTS-TASKS-SETUP.md](PROJECTS-TASKS-SETUP.md) |
| 7 | گفتگوها و پیام‌رسانی | [MESSAGING-SETUP.md](MESSAGING-SETUP.md) |
| 8 | پنل مدیریت و فضای مشتری | [PHASE-8-REPORT.md](PHASE-8-REPORT.md) |

این فازها در PRهای زنجیره‌ای #13 تا #20 توسعه داده شده‌اند و تا زمان ادغام، نباید فرض شود که روی `main` قرار دارند. ترتیب ادغام باید از PR #13 تا #20 رعایت شود.

## دستورات توسعه

```bash
composer install
composer lint
composer test
```

GitHub Actions اکنون این بررسی‌ها را اجرا می‌کند:
- PHP lint و PHPUnit مبتنی بر SQLite.
- Composer و npm dependency audits و build فرانت‌اند.
- Import Schema مرجع و اجرای Migrationهای Phase 2 و Phase 5 روی MariaDB 10.4.32 آزمایشی.
- HTTP/API smoke با PHP built-in server و fixtureهای آزمایشی MariaDB.
- Playwright/Chromium برای پنل مدیریت و فضای مشتری در عرض‌های 390، 768 و 1440 پیکسل.

این CI محیط Windows XAMPP، تحویل واقعی ایمیل، HTTPS پشت reverse proxy و بررسی بصری نهایی مالک را جایگزین نمی‌کند. جزئیات در [SECURITY-QA-AUDIT.md](SECURITY-QA-AUDIT.md) و [PHASE-8-OWNER-TEST-PLAN.md](PHASE-8-OWNER-TEST-PLAN.md) آمده است.

## Migrationهای نیازمند اقدام مالک محیط

- `PHASE-2-AUTH-MIGRATION.sql`
- `PHASE-5-MIGRATION.sql`

این فایل‌ها در مخزن هستند اما به‌صورت خودکار روی دیتابیس محلی/سرور اجرا نشده‌اند. قبل از اجرا backup بگیر و دستورالعمل هر Migration را بررسی کن. Migration فاز ۵ ستون nullable `clients.user_id` و رابطه آن با `users.id` را ایجاد می‌کند؛ برای مالکیت پروژه توسط حساب مشتری لازم است.

## نکات امنیتی و عملیاتی

- همه Queryها باید پارامتری باشند؛ ورودی کاربر نباید به‌عنوان SQL identifier یا syntax استفاده شود.
- کنترل دسترسی در Service سمت سرور انجام می‌شود؛ مخفی‌کردن دکمه در UI امنیت ایجاد نمی‌کند.
- مالکیت پروژه و عضویت تیم جدا از RBAC بررسی می‌شوند تا IDOR رخ ندهد.
- ارسال ایمیل با `mail()` best-effort است و تحویل قطعی را تضمین نمی‌کند.
- تست MariaDB، HTTP، ارسال ایمیل، اجرای Migration و بررسی مرورگر باید روی محیط واقعی پروژه انجام شوند؛ موفقیت CI این موارد را اثبات نمی‌کند.

## فاز بعدی

- فاز ۹: تست جامع، سخت‌سازی و آماده‌سازی انتشار

جزئیات و معیارهای خروج در [ROADMAP-BACKEND.md](ROADMAP-BACKEND.md) قرار دارد.

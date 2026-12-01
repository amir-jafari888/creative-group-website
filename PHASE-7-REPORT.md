# گزارش فاز هفت — گفتگوها و پیام‌رسانی

**Branch:** `feature/phase-7-messaging`  
**Base:** `feature/phase-6-projects-tasks`  
**PR:** [#19](https://github.com/amir-jafari888/creative-group-website/pull/19)  
**وضعیت:** پیاده‌سازی و CI موفق؛ PR باز و ادغام‌نشده است.  
**وضعیت:** پیاده‌سازی در شاخه feature؛ هنوز ادغام نشده است.

## دامنه پیاده‌سازی

- Repository و Service مستقل برای گفتگو، شرکت‌کنندگان، پیام‌ها و پیوست‌ها.
- API احراز هویت‌شده JSON از مسیر `?page=messaging-api`.
- ایجاد/بازیابی گفتگوی باز متصل به دقیقاً یک پروژه یا درخواست؛ قفل ردیف و Transaction برای جلوگیری از ایجاد هم‌زمان گفتگوهای تکراری.
- افزودن خودکار مشتری و اعضای فعال پروژه به گفتگوی پروژه؛ افزودن مشتری و تیم دارای مجوز مشاهده درخواست به گفتگوی درخواست.
- فهرست گفتگوها با Pagination، تعداد پیام و unread count.
- تاریخچه پیام با Pagination، ترتیب زمانی و metadata پیوست بدون افشای مسیر ذخیره‌سازی.
- پیام متنی، یادداشت داخلی تیم، ویرایش محدود به نویسنده تا ۱۵ دقیقه و حذف نرم.
- ثبت زمان آخرین مطالعه برای هر شرکت‌کننده.
- مدیریت شرکت‌کنندگان و وضعیت باز/بسته گفتگو با مجوز `messages.manage`.
- کنترل دسترسی participant/project/client و fail-closed در صورت نبود اتصال امن حساب مشتری.
- Rate limiting برای نوشتن و آپلود.
- پیوست PDF/JPEG/PNG/WebP/TXT/CSV تا ۱۰ MiB با تشخیص MIME واقعی، نام تصادفی، ذخیره خصوصی خارج از document root، و دانلود کنترل‌شده.
- Activity Logs برای ایجاد گفتگو، ارسال/ویرایش/حذف پیام، پیوست و مدیریت گفتگو.

## وضعیت Schema

چهار جدول `conversations`, `conversation_participants`, `messages` و `message_attachments`، کلیدها و ایندکس‌های موردنیاز و مجوزهای `messages.view/manage` در Schema موجود بودند. Migration جدیدی برای فاز ۷ نیاز نیست.

**وابستگی محیطی:** برای دسترسی مشتری از طریق حساب کاربری، Migration فاز ۵ یعنی `PHASE-5-MIGRATION.sql` باید روی دیتابیس مقصد اجرا شده باشد. این فاز آن Migration را اجرا نمی‌کند.

## فایل‌ها

- `app/Repositories/MessagingRepository.php`
- `app/Services/MessagingService.php`
- `app/Controllers/MessagingController.php`
- تغییر `app/bootstrap.php`, `app/Config/app.php`, `.env.example`, `index.php`
- `tests/Unit/MessagingServiceTest.php`
- `MESSAGING-SETUP.md`

## خارج از دامنه

- رابط کاربری گفتگوها و تجربه کامل مشتری/مدیر در فاز ۸ ساخته می‌شود.
- WebSocket و push notification پیاده‌سازی نشده‌اند؛ API برای polling قابل استفاده است.
- ارسال ایمیل/اعلان real-time در این فاز اضافه نشده است.
- اجرای Migration فاز ۵، تست MariaDB/XAMPP، تست HTTP واقعی، upload واقعی و بررسی permission فایل‌ها در محیط مالک پروژه باقی می‌ماند.

## تست‌ها

آخرین CI روی commit `554851dfa4a07ececffff33692fff8ee5f4062a4` موفق شد: PHP Lint و PHPUnit؛ **60 tests, 110 assertions** روی PHP 8.2. [مشاهده اجرای CI](https://github.com/amir-jafari888/creative-group-website/actions/runs/46679248298).

تست SQLite اثبات‌کننده سازگاری کامل با MariaDB 10.4 نیست. تست XAMPP/MariaDB، upload/download واقعی HTTP و permissionهای فایل سیستم باید در محیط مقصد انجام شوند.
